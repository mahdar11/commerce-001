# Perancangan E-Commerce Fashion

Dec 7, 2026 · @Mahdar Fajari

Dokumen ini terdiri dari tiga tab: PRD (tab ini), FSD untuk spesifikasi fungsional, dan ERD untuk desain database PostgreSQL.

## 1. Ringkasan Produk

Platform ini adalah toko online single-brand/multi-kategori untuk produk fashion: pakaian wanita, pakaian pria, mukena & busana muslim, jaket, tas, sepatu, sandal, dan aksesoris. Pembeli bisa mencari produk, memilih varian (ukuran × warna), membayar online, dan melacak paket JNE langsung dari akun mereka.

**Masalah yang diselesaikan**

- Penjualan fashion via chat/WhatsApp sulit diskalakan: stok per ukuran-warna sering tidak sinkron, ongkir dihitung manual, resi diinput manual.
- Pembeli butuh kepastian: ukuran yang tersedia, total ongkir sebelum bayar, dan status pengiriman tanpa harus bertanya ke admin.

**Pendekatan**

- Satu codebase Laravel dengan arsitektur **modular monolith** (tiap domain = modul terpisah dengan batas yang jelas), frontend **Svelte** via Inertia.js, database **PostgreSQL**.
- Integrasi **JNE** end-to-end: cek tarif saat checkout, generate resi (AWB) setelah order dibayar, dan tracking otomatis.

| Kategori | Contoh sub-kategori | Atribut varian utama |
| --- | --- | --- |
| Pakaian wanita | Blouse, dress, gamis, rok, celana | Ukuran (S–XXL / all size), warna |
| Pakaian pria | Kemeja, kaos, koko, celana | Ukuran, warna |
| Mukena & muslim | Mukena dewasa, mukena anak, sajadah | Ukuran (dewasa/anak), warna, motif |
| Jaket | Bomber, parka, hoodie | Ukuran, warna |
| Tas | Tote, ransel, selempang | Warna (ukuran opsional) |
| Sepatu | Sneakers, pantofel, flat shoes | Ukuran EU 36–45, warna |
| Sandal | Sandal jepit, slide, sandal wanita | Ukuran EU, warna |

## 2. Tujuan & Metrik Keberhasilan

Target MVP: pembeli bisa menyelesaikan pembelian dari pencarian sampai paket JNE terlacak tanpa campur tangan admin, dengan stok per varian selalu akurat.

| Tujuan | Metrik | Target awal (3 bulan setelah rilis) |
| --- | --- | --- |
| Checkout mulus | Conversion rate (sesi → order dibayar) | ≥ 1,5% |
| Checkout mulus | Cart abandonment | ≤ 70% |
| Stok akurat | Order dibatalkan karena stok habis | < 0,5% dari total order |
| Operasional efisien | Waktu dari order dibayar → resi JNE terbit | ≤ 1 jam kerja (otomatis) |
| Pengalaman cepat | LCP halaman produk (mobile, 4G) | ≤ 2,5 detik |
| Pengalaman cepat | p95 response time API | ≤ 300 ms |
| Kepercayaan | Tiket CS “paket saya di mana?” | Turun ≥ 60% vs. sebelum platform |
| Keandalan | Uptime bulanan | ≥ 99,5% |

Angka target di atas adalah titik awal yang wajar untuk toko fashion baru di Indonesia; sesuaikan setelah ada data baseline.

## 3. Persona & Peran Pengguna

Pengguna terbagi ke sisi pembeli (storefront) dan sisi back-office (panel admin); hak akses dikelola dengan role & permission (RBAC).

| Persona | Siapa | Kebutuhan utama | Hambatan saat ini |
| --- | --- | --- | --- |
| Pembeli (Customer) | Wanita & pria 18–45 th, mayoritas belanja lewat HP | Cari produk cepat, cek ukuran tersedia, tahu ongkir sebelum bayar, lacak paket | Ukuran sering habis setelah transfer, ongkir tidak jelas |
| Tamu (Guest) | Pengunjung belum login | Lihat katalog, simpan keranjang, checkout tanpa daftar (opsional) | Dipaksa daftar sebelum lihat harga akhir |
| Super Admin | Pemilik toko | Atur produk, harga, promo, lihat laporan penjualan | Data tersebar di chat & spreadsheet |
| Admin Katalog | Staf konten | Upload produk, foto, varian, size chart | Input berulang untuk tiap warna-ukuran |
| Admin Order / CS | Staf operasional | Proses pesanan, retur, jawab pertanyaan status | Cek resi manual ke situs JNE |
| Staf Gudang | Packing & penyerahan ke JNE | Daftar pesanan siap kirim, cetak label & resi, update stok masuk | Label ditulis tangan |

## 4. Ruang Lingkup

MVP fokus pada satu alur inti: katalog → keranjang → checkout dengan ongkir JNE → bayar → resi otomatis → tracking. Fitur pemasaran lanjutan masuk fase berikutnya.

**Masuk MVP (Fase 1)**

- Katalog multi-kategori dengan varian ukuran × warna, size chart per produk, galeri foto per warna
- Pencarian + filter (kategori, harga, ukuran, warna, gender) dan sort
- Registrasi/login (email + password, opsional Google), alamat tersimpan, wishlist; akun reseller dengan harga khusus (disetujui admin)
- Keranjang (tamu & member), checkout wajib login, voucher sederhana (nominal/persen)
- Ongkir JNE real-time (REG, YES, OKE) berdasarkan berat & kode tujuan
- Pembayaran online via Xendit (VA, QRIS, e-wallet) + webhook
- Reservasi stok saat checkout, pelepasan otomatis bila tidak dibayar
- Generate resi JNE otomatis, cetak label, tracking di akun pembeli
- Panel admin: produk, stok, order, pengiriman, voucher, user & role, laporan dasar
- Notifikasi email (order dibuat, dibayar, dikirim, selesai)

**Fase 2**

- Retur & refund, review produk dengan foto, flash sale & bundling
- Notifikasi WhatsApp, loyalty point, rekomendasi produk
- COD JNE, multi-gudang, kurir tambahan (adapter shipping sudah disiapkan)

**Di luar ruang lingkup**

- Marketplace multi-seller, aplikasi mobile native, sinkronisasi ke Shopee/Tokopedia/TikTok Shop, pengiriman internasional

## 5. Kebutuhan Fungsional per Modul

Setiap modul di bawah menjadi satu modul Laravel (`Modules/<Nama>`). Kode FR dipakai sebagai acuan di FSD dan test.

| Kode | Modul | Kebutuhan | Prioritas |
| --- | --- | --- | --- |
| FR-01 | Identity | Registrasi, login, verifikasi email, lupa password, login Google | Must |
| FR-02 | Identity | Role & permission admin (Super Admin, Katalog, Order, Gudang) | Must |
| FR-03 | Customer | Profil, buku alamat (provinsi–kota–kecamatan + kode tujuan JNE), wishlist | Must |
| FR-04 | Catalog | CRUD produk, kategori bertingkat, brand, tag, atribut (ukuran, warna, bahan) | Must |
| FR-05 | Catalog | Varian SKU (ukuran × warna) dengan harga, berat, dan foto sendiri | Must |
| FR-06 | Catalog | Size chart per produk/kategori (lingkar dada, panjang, ukuran kaki cm) | Must |
| FR-07 | Inventory | Stok per SKU, reservasi saat checkout, mutasi stok tercatat (stock ledger) | Must |
| FR-08 | Search | Pencarian teks + filter kategori, harga, ukuran, warna, gender, sort | Must |
| FR-09 | Cart | Keranjang tamu (session/token) & member, merge saat login | Must |
| FR-10 | Checkout | Pilih alamat, pilih layanan JNE + ongkir, voucher, ringkasan total | Must |
| FR-11 | Payment | Buat invoice Xendit, terima callback, verifikasi callback token | Must |
| FR-12 | Shipping | Cek tarif JNE, generate resi, cetak label, tracking terjadwal | Must |
| FR-13 | Order | Siklus status order, pembatalan, riwayat status, invoice PDF | Must |
| FR-14 | Promotion | Voucher nominal/persen, minimal belanja, kuota, masa berlaku | Should |
| FR-15 | Notification | Email transaksional (antrian/queue) | Must |
| FR-16 | CMS | Banner homepage, halaman statis (FAQ, kebijakan retur) | Should |
| FR-17 | Report | Dashboard penjualan, produk terlaris, stok menipis, ekspor CSV | Should |
| FR-18 | Review | Ulasan & rating dari pembeli terverifikasi | Could (Fase 2) |
| FR-19 | Order | Retur & refund | Could (Fase 2) |
| FR-20 | Audit | Log aktivitas admin (siapa mengubah apa, kapan) | Must |
| FR-21 | Customer, Catalog | Akun reseller (pengajuan + persetujuan admin) dan harga khusus reseller per varian, termasuk harga bertingkat per jumlah | Must |

## 6. Kebutuhan Non-Fungsional

| Kode | Aspek | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Performa | p95 API ≤ 300 ms; LCP halaman produk ≤ 2,5 dtk di mobile; gambar WebP/AVIF responsif + lazy load |
| NFR-02 | SEO | SSR untuk halaman publik (Inertia SSR), URL slug, meta & Open Graph, sitemap.xml, schema.org Product |
| NFR-03 | Keamanan | OWASP Top 10 & ASVS L2: CSRF, rate limit login/checkout, password bcrypt/argon2id, 2FA untuk admin |
| NFR-04 | Keamanan | Verifikasi signature webhook payment; kredensial JNE & payment di env/secret manager, tidak di repo |
| NFR-05 | Integritas data | Harga & total selalu dihitung ulang di server; transaksi DB + row lock untuk stok; idempotency key untuk webhook & pembuatan resi |
| NFR-06 | Ketersediaan | Uptime ≥ 99,5%; kegagalan API JNE tidak memblokir pembayaran (resi dibuat lewat queue dengan retry) |
| NFR-07 | Skalabilitas | Stateless app server; Redis untuk cache, session, queue; siap scale horizontal |
| NFR-08 | Kualitas kode | Coverage ≥ 80% untuk Domain/Application layer; PHPStan level 8 (Larastan); Pint; ESLint + svelte-check |
| NFR-09 | Observabilitas | Log terstruktur JSON, error tracking (Sentry), metrik queue (Horizon), health check endpoint |
| NFR-10 | Privasi | Kepatuhan UU PDP No. 27/2022: persetujuan, hak hapus akun (masa tunggu 3 hari, pesanan yang pernah dibayar disimpan 10 tahun), data pribadi tidak tampil di log |
| NFR-11 | Aksesibilitas | WCAG 2.1 AA untuk storefront (kontras, label form, navigasi keyboard) |
| NFR-12 | Backup | Backup PostgreSQL harian + PITR (WAL), retensi 14 hari, uji restore bulanan |

## 7. Arsitektur & Tech Stack

Sistem dibangun sebagai **modular monolith**: satu deployment Laravel, tetapi tiap domain adalah modul dengan model, service, route, dan migration sendiri. Modul hanya boleh berkomunikasi lewat *contract* (interface) publik atau *domain event*, tidak boleh query tabel modul lain secara langsung.

&#91;embedded content: arsitektur sistem · 15 modul, 2 adapter eksternal\]

| Lapisan | Teknologi | Catatan |
| --- | --- | --- |
| Backend | PHP 8.3+, Laravel 12 | Modul di `Modules/<Nama>` (nwidart/laravel-modules atau struktur manual) |
| Frontend | Svelte 5 + Inertia.js v2 + Vite, Tailwind CSS | SSR untuk storefront (SEO), SPA-feel untuk admin |
| Database | PostgreSQL 16 | `jsonb` untuk atribut fleksibel, `pg_trgm` + full-text search untuk pencarian MVP |
| Cache/queue | Redis + Laravel Horizon | Queue untuk resi JNE, email, sinkron tracking |
| Storage | S3-compatible (AWS S3 / MinIO / R2) | Foto produk, label & invoice PDF |
| Auth | Laravel Fortify/Sanctum, spatie/laravel-permission | Session untuk web, token Sanctum untuk API |
| Testing | Pest, Larastan, Vitest + Testing Library, Playwright | Lihat skill TDD & security test |
| Infra | Docker, Nginx, PHP-FPM / Octane, GitHub Actions CI | Staging & production terpisah |

Struktur internal tiap modul:

```
Modules/Shipping/
  Domain/          # Entity, Value Object, Enum, Event, Contract (interface)
  Application/     # Action/UseCase, DTO, Query
  Infrastructure/  # Eloquent model & repository, JneClient (adapter), Job
  Http/            # Controller, FormRequest, Resource, routes
  Database/        # migrations, factories, seeders
  Tests/           # Unit, Feature, Arch
  resources/js/    # halaman & komponen Svelte milik modul
```

## 8. Asumsi, Risiko & Pertanyaan Terbuka

**Asumsi**

- Toko single-seller dengan satu gudang asal pengiriman di MVP.
- Payment gateway: **Xendit** (Invoice API); modul Payment tetap memakai interface agar penyedia bisa diganti.
- Akun JNE korporat/online shop sudah ada (username, API key, kode cabang & kode customer dari JNE).
- Harga sudah termasuk PPN; mata uang tunggal IDR, disimpan sebagai integer rupiah.

**Risiko**

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| API JNE lambat/down saat checkout | Pembeli tidak bisa lihat ongkir | Cache tarif per (asal, tujuan, berat) 6–24 jam; timeout 5 dtk; pesan fallback |
| Kode tujuan JNE tidak cocok dengan alamat | Ongkir salah / resi gagal | Tabel mapping kecamatan → kode JNE, alamat dipilih dari dropdown bukan teks bebas |
| Overselling saat promo | Order dibatalkan, reputasi turun | Reservasi stok + `SELECT … FOR UPDATE`, TTL reservasi 30–60 menit |
| Webhook pembayaran ganda/terlambat | Order dobel diproses | Idempotency key + status machine yang menolak transisi tidak valid |
| Ukuran tidak cocok → banyak retur | Biaya logistik naik | Size chart wajib, panduan ukur, ulasan “ukuran pas/kecil/besar” (Fase 2) |
| Batas modul bocor (modul saling akses tabel) | Monolith sulit dipecah | Aturan arsitektur dicek otomatis (Pest arch test / deptrac) |

**Keputusan & pertanyaan terbuka**

| Topik | Keputusan | Dampak ke desain |
| --- | --- | --- |
| Payment gateway | Xendit | Adapter `XenditInvoiceGateway`, callback diverifikasi dengan `x-callback-token` |
| Checkout tamu | Wajib login | Tamu boleh mengisi keranjang; saat checkout diarahkan login/daftar, keranjang digabung |
| Layanan JNE | REG, YES, OKE | Whitelist layanan di config; JTR tidak ditawarkan |
| Reseller | Ada harga khusus reseller | FR-21: grup pelanggan, persetujuan reseller, harga per varian + bertingkat |
| Skala awal | ±500 SKU, ±100 order/hari | Beban rendah: satu server aplikasi + PostgreSQL + Redis cukup untuk MVP; arsitektur tetap bisa di-scale |

- [ ] Asuransi pengiriman JNE: wajib, opsional, atau tidak ditawarkan? Sementara diasumsikan opsional (pembeli memilih saat checkout).

## 9. Roadmap Rilis

MVP diperkirakan rilis di minggu ke-12 dengan tim kecil; tiap fase diakhiri demo dan semua test hijau di CI.

&#91;embedded content: roadmap rilis · 6 fase, 2 gate\]

Gate 1 memastikan integrasi pihak ketiga berjalan di sandbox sebelum UAT; Gate 2 adalah syarat keamanan sebelum kredensial production dipakai.
