# CLAUDE.md — E-Commerce Fashion (Laravel modular + Svelte + PostgreSQL)

File ini dibaca Claude setiap sesi di repo ini. Isinya ringkasan keputusan desain; detail lengkap ada di `docs/`.

## Produk

Toko online single-seller untuk fashion: pakaian wanita, pakaian pria, mukena & busana muslim, jaket, tas, sepatu, sandal. Pembeli memilih varian ukuran × warna, bayar online lewat Xendit, paket dikirim lewat JNE dengan resi otomatis dan tracking di akun pembeli. Ada harga khusus reseller.

Dokumen acuan (sumber kebenaran, baca sebelum membangun fitur):
- `docs/PRD.md` — tujuan, persona, scope MVP, FR-01..FR-21, NFR, roadmap
- `docs/FSD.md` — aturan bisnis per modul, alur checkout → bayar → resi, state machine order, endpoint, AC-01..AC-15
- `docs/ERD.md` — 40 tabel, kamus data, constraint, contoh DDL

## Keputusan yang sudah final

| Topik | Keputusan |
| --- | --- |
| Payment | Xendit Invoice API (`POST /v2/invoices`), callback diverifikasi header `x-callback-token` (tanpa HMAC) + cek `paid_amount` + konfirmasi `GET /v2/invoices/{id}` |
| Kurir | JNE saja di MVP; layanan REG, YES, OKE (JTR tidak). Endpoint: `pricedev`, `generatecnote`, `list/v1/cnote/{AWB}` — cocokkan nama field dengan dokumen resmi dari JNE |
| Checkout | Wajib login. Tamu boleh mengisi keranjang (cookie `cart_token`), digabung saat login |
| Reseller | Grup pelanggan `retail`/`reseller`, pengajuan disetujui admin, harga bertingkat di `variant_group_prices`; tier dihitung per produk (campur ukuran/warna) |
| Skala awal | ±500 SKU, ±100 order/hari |
| Belum final | Asuransi JNE (sementara: opsional, dipilih pembeli) |

## Tech stack

- PHP 8.3+, Laravel 12, modular monolith di `Modules/<Nama>` (nwidart/laravel-modules atau struktur manual)
- Svelte 5 + Inertia.js v2 + Vite + Tailwind; SSR untuk storefront (SEO)
- PostgreSQL 16 (ekstensi `pg_trgm`, `unaccent`, `citext`), Redis + Horizon (cache, session, queue)
- Storage S3-compatible untuk foto & label PDF
- Auth: Fortify/Sanctum, spatie/laravel-permission, 2FA wajib untuk admin
- Test: Pest (+ arch test), Larastan level 8, Pint, Vitest + Testing Library, Playwright

## Modul

Identity · Customer · Catalog · Inventory · Search · Cart · Checkout · Order · Payment (Xendit) · Shipping (JNE) · Promotion · Notification · CMS · Report · Audit · Shared Kernel

Aturan batas modul: modul lain hanya memakai `Domain/Contracts` dan `Domain/Events` milik modul pemilik. Tidak boleh memakai Eloquent model atau tabel modul lain secara langsung.

## Aturan yang tidak boleh dilanggar

1. Uang = integer rupiah (`bigint`), Value Object `Money`. Berat = gram.
2. Harga, diskon, ongkir, total dihitung ulang di server. Nilai dari client diabaikan. Harga retail vs reseller hanya dari `PriceResolver` berdasarkan akun login.
3. Stok: reservasi saat order dibuat (`lockForUpdate`, urut `variant_id`), dikurangi permanen hanya setelah callback Xendit `PAID` tervalidasi. Constraint DB `reserved <= on_hand`.
4. Order menjadi `paid` hanya lewat callback Xendit yang valid, bukan dari halaman redirect.
5. Resi JNE dibuat di queue (`CreateJneAwbJob`, unik per order, retry dengan backoff), bukan di request HTTP.
6. Webhook/callback idempoten (unik per provider + invoice id + status). Endpoint checkout menerima `Idempotency-Key`.
7. Kredensial hanya lewat `config()`; tidak ada secret di repo atau log.

## Cara kerja di repo ini

- Pakai skill di `.claude/skills/`:
  - `tdd-laravel-svelte` — setiap fitur dimulai dari test yang gagal, mengacu kode AC di FSD
  - `clean-code-laravel-svelte` — struktur modul, penamaan, checklist review
  - `security-test-ecommerce-laravel` — threat model T1–T17, test keamanan, gate rilis
- Test memakai PostgreSQL (bukan SQLite). `Http::preventStrayRequests()` aktif; JNE/Xendit selalu di-fake dengan fixture.
- Commit kecil di kondisi hijau, pesan menyebut FR/AC, contoh `feat(inventory): reserve stock atomically (AC-01)`.

## Perintah

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=8
./vendor/bin/pest --parallel
npm run lint && npm run check && npm run test
```

## Variabel lingkungan

```
DB_CONNECTION=pgsql
REDIS_HOST=127.0.0.1
JNE_BASE_URL=
JNE_USERNAME=
JNE_API_KEY=
JNE_BRANCH=
JNE_CUST_NO=
JNE_ORIGIN_CODE=
XENDIT_SECRET_KEY=        # mode test: xnd_development_...
XENDIT_CALLBACK_TOKEN=
```

## Status & langkah berikutnya

Desain selesai (PRD, FSD, ERD). Update terakhir: 2026-12-10 (`main` @ `17e9ed1`).

Sudah ada:
- Scaffold Laravel 12 modular (`Modules/Identity`, `Modules/SharedKernel`), Inertia/Svelte 5 SSR, Tailwind, Vite.
- Tooling: Pest + `tests/Arch`, Larastan, Pint, ESLint, Vitest, CI GitHub Actions (`.github/workflows/ci.yml`, Postgres 16 + Redis 7).
- Modul Identity: login admin, 2FA TOTP wajib untuk admin, RBAC via spatie/laravel-permission (FR-02, AC-11).

Keputusan: development lokal tanpa Docker. Postgres 16 dan Redis 7 dipasang langsung di mesin (lihat README).

Belum ada:
- Modul Catalog, Inventory, dan modul lain di luar Identity/SharedKernel.

1. Fase 0 (minggu 1–2): selesai.
2. Fase 1A (minggu 3–5): Catalog + Inventory, mulai dari AC-01 (reservasi stok tanpa overselling).
3. Fase 1B (minggu 6–8): Cart, Checkout, Xendit, harga reseller.
4. Fase 1C (minggu 9–11): JNE (tarif, resi, label, tracking), Order, panel admin, email.
5. Minggu 12: UAT, security test, go-live (gate: nol temuan kritis/tinggi).
