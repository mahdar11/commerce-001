# FSD — Functional Specification

## 1. Konvensi Umum

Semua modul mengikuti konvensi yang sama agar perilaku sistem konsisten dan mudah dites.

| Aspek | Aturan |
| --- | --- |
| Uang | Integer rupiah (`bigint`), tanpa desimal. Contoh Rp149.000 → `149000`. Value Object `Money` di Shared Kernel |
| Berat | Integer gram. Berat kiriman = Σ(berat varian × qty) + berat packing, dibulatkan ke atas per kg untuk JNE |
| ID | `bigint` identity untuk PK internal; `ulid` publik untuk URL/API (order, customer) agar tidak bisa ditebak |
| Nomor order | Format `INV/YYYYMMDD/XXXXXX` (6 karakter acak), unik |
| Waktu | Disimpan `timestamptz` UTC; ditampilkan Asia/Jakarta (WIB) |
| Versi API | Prefix `/api/v1`; perubahan breaking → `/api/v2` |
| Validasi | Semua input lewat `FormRequest`; harga, ongkir, diskon tidak pernah diterima dari client |
| Idempotensi | Endpoint pembuat transaksi menerima header `Idempotency-Key`; webhook disimpan per `event_id` |
| Bahasa | UI Bahasa Indonesia; kode, nama tabel & kolom dalam Bahasa Inggris |

Format error API (JSON):

```json
{
  "message": "Stok tidak mencukupi untuk satu atau lebih item.",
  "code": "INSUFFICIENT_STOCK",
  "errors": { "items.0.qty": ["Stok tersisa 2."] },
  "trace_id": "01JF3Q..."
}
```

| HTTP | Kapan dipakai |
| --- | --- |
| 422 | Validasi gagal / aturan bisnis ditolak (stok, voucher) |
| 401 / 403 | Belum login / tidak punya izin |
| 404 | Resource tidak ada atau bukan milik user (jangan bocorkan keberadaannya) |
| 409 | Konflik state (order sudah dibayar, idempotency key dipakai ulang dengan body berbeda) |
| 429 | Rate limit terlampaui |
| 502 / 503 | Layanan eksternal (JNE, payment) gagal; pesan ramah + retry |

## 2. Catalog & Inventory (FR-04 s.d. FR-08)

Satu **produk** punya banyak **varian (SKU)**; setiap kombinasi ukuran × warna adalah satu SKU dengan stok, harga, dan berat sendiri.

**Aturan produk**

- Status produk: `draft` → `active` ⇄ `archived`. Hanya `active` yang tampil di storefront. `archived` ditampilkan sebagai **Nonaktif**: admin menonaktifkan produk aktif untuk menghentikan penjualan, dan bisa mengaktifkannya lagi (keputusan 2026-12-16, menggantikan arsip permanen). Mengaktifkan lagi memeriksa syarat yang sama dengan aktivasi pertama dan tidak mengubah tanggal terbit pertama. Produk tidak pernah kembali ke draf.
- Varian hanya bisa dihapus (soft delete) selama produk masih draf dan stoknya kosong. Setelah produk aktif, varian cukup dinonaktifkan. Generate ulang kombinasi yang dihapus memulihkan varian itu.
- Produk aktif wajib punya ≥ 1 varian aktif, ≥ 1 foto, kategori, berat > 0, dan size chart (kecuali kategori Tas).
- Slug unik, dibuat dari nama; perubahan slug menyimpan redirect 301 dari slug lama.
- Generator varian: admin memilih nilai atribut (mis. Ukuran: S, M, L; Warna: Hitam, Navy) → sistem membuat 6 SKU sekaligus, admin isi harga/stok per baris.
- Format SKU: `<KODE-PRODUK>-<WARNA>-<UKURAN>`, contoh `MKN-0012-HTM-L`. Unik global.
- Foto boleh terikat ke warna tertentu; saat pembeli memilih warna, galeri berganti.
- Harga coret: `compare_at_price` harus > `price`; diskon % dihitung otomatis untuk badge.

**Aturan stok**

| Konsep | Definisi |
| --- | --- |
| `on_hand` | Fisik di gudang |
| `reserved` | Ditahan untuk order yang menunggu pembayaran |
| `available` | `on_hand − reserved`, yang ditampilkan ke pembeli |
| Stock ledger | Setiap perubahan stok = 1 baris mutasi (`in`, `out`, `reserve`, `release`, `adjust`) dengan referensi (order, PO, stock opname) |

1. Saat order dibuat: kunci baris stok (`SELECT … FOR UPDATE`, urut berdasarkan `variant_id` untuk menghindari deadlock), cek `available ≥ qty`, tambah `reserved`.
2. Saat pembayaran sukses: `on_hand −= qty`, `reserved −= qty`, ledger `out`.
3. Saat order kedaluwarsa/dibatalkan: `reserved −= qty`, ledger `release`.
4. Batas waktu reservasi mengikuti masa berlaku pembayaran (default 60 menit, bisa diatur).
5. Stok ≤ ambang (default 3) memicu notifikasi “stok menipis” ke admin.

**Pencarian & filter (FR-08)**

- Kata kunci dicari di nama, deskripsi, kategori, dan SKU memakai PostgreSQL full-text (`tsvector` bahasa `simple`) + `pg_trgm` untuk salah ketik.
- Filter: kategori (termasuk anak kategori), gender, rentang harga, ukuran, warna, ketersediaan stok. Sort: terbaru, terlaris, harga naik/turun.
- Hasil dipaginasi 24 produk per halaman; filter tersimpan di query string agar bisa dibagikan dan diindeks.

## 3. Cart & Checkout (FR-09, FR-10, FR-14)

Keranjang hanya menyimpan `variant_id` + `qty`; semua harga dihitung ulang dari database setiap kali keranjang atau checkout dibuka.

**Keranjang**

- Tamu: keranjang diikat ke token di cookie (`cart_token`, 30 hari). Member: diikat ke `customer_id`.
- Checkout wajib login. Saat tamu login atau mendaftar, item digabung ke keranjang member (qty dijumlahkan, dipotong ke stok tersedia).
- Batas: maks 10 per SKU, maks 50 baris per keranjang. Item yang stoknya habis ditandai dan tidak ikut checkout.

**Langkah checkout**

1. Ringkasan item (harga terbaru, peringatan jika harga berubah sejak dimasukkan keranjang).
2. Alamat pengiriman: pilih dari buku alamat atau tambah baru (provinsi → kota → kecamatan dari dropdown; kecamatan menentukan kode tujuan JNE).
3. Pilih layanan JNE: sistem memanggil modul Shipping → daftar layanan + ongkir + estimasi hari.
4. Voucher (opsional): validasi masa berlaku, kuota global & per user, minimal belanja, kategori berlaku. Bila voucher dibatasi kategori, potongan dan minimal belanja hanya menghitung barang dari kategori itu beserta subkategorinya. Kuota kembali bila order kedaluwarsa atau dibatalkan sebelum dibayar.
5. Konfirmasi → `POST /checkout` dengan `Idempotency-Key` → order dibuat (status `pending_payment`), stok direservasi, transaksi payment dibuat → pembeli diarahkan ke halaman bayar.
   - Satu isi keranjang hanya menjadi satu order; checkout lain yang bersamaan ditolak 422 `CART_CHANGED`.
   - Paling banyak 3 order belum dibayar per pembeli; selebihnya ditolak 422 `TOO_MANY_UNPAID_ORDERS`.

**Rumus total (dihitung di server, modul Checkout)**

```
subtotal        = Σ (unit_price × qty)   // unit_price = harga reseller (sesuai tier qty) bila akun reseller aktif, selain itu harga retail
diskon_voucher  = min(nilai_voucher, maks_diskon, subtotal)
berat_kirim_g   = Σ (weight_g × qty) + berat_packing_g
berat_jne_kg    = ceil(berat_kirim_g / 1000)   // JNE: min 1 kg, aturan pembulatan per layanan dikonfirmasi dgn JNE
ongkir          = tarif_per_kg(layanan, asal, tujuan) × berat_jne_kg   // atau harga dari respons JNE
grand_total     = subtotal − diskon_voucher + ongkir + biaya_asuransi
```

Semua komponen disimpan sebagai snapshot di order (`subtotal`, `discount_total`, `shipping_cost`, `grand_total`) supaya perubahan harga produk di kemudian hari tidak mengubah order lama.

## 4. Alur Checkout → Bayar → Resi

Stok dikunci saat order dibuat dan baru dikurangi permanen setelah webhook pembayaran tervalidasi; pembuatan resi JNE berjalan asinkron dari event `OrderPaid`.

&#91;embedded content: alur checkout → bayar → resi · 7 partisipan, 4 tahap\]

Callback Xendit (garis berwarna) adalah satu-satunya jalan order menjadi `paid`; halaman “terima kasih” di browser tidak pernah mengubah status.

## 5. Payment — Xendit (FR-11)

Modul Payment mendefinisikan `PaymentGateway` (interface) dengan implementasi `XenditInvoiceGateway` memakai Xendit Invoice API (halaman checkout hosted Xendit); modul lain hanya memanggil interface dan mendengarkan event `PaymentSucceeded` / `PaymentFailed`.

| Langkah | Detail |
| --- | --- |
| Kredensial | Secret API key Xendit (mode test `xnd_development_…`, mode live terpisah) + callback verification token dari dashboard. Disimpan di `.env`: `XENDIT_SECRET_KEY`, `XENDIT_CALLBACK_TOKEN` |
| Buat invoice | `POST https://api.xendit.co/v2/invoices`, Basic Auth (secret key sebagai username). Body: `external_id` = nomor order, `amount` = `grand_total`, `payer_email`, `description`, `invoice_duration` = 3600 detik, `items`, `customer`, `success_redirect_url`, `failure_redirect_url` |
| Respons | `id`, `invoice_url`, `status` (`PENDING`), `expiry_date` → disimpan di `payments`; pembeli diarahkan ke `invoice_url` |
| Metode bayar | VA bank, QRIS, e-wallet — sesuai channel yang aktif di akun Xendit |
| Callback | `POST /api/v1/webhooks/xendit/invoice` (tanpa CSRF, tanpa auth sesi). Didaftarkan di dashboard Xendit (Settings → Callbacks → Invoices) dan centang opsi notifikasi saat invoice expired |
| Verifikasi | Xendit tidak menandatangani payload (tanpa HMAC); header `x-callback-token` dibandingkan dengan token dashboard memakai `hash_equals`. Token salah/kosong → 403 |
| Validasi isi | `external_id` harus cocok dengan order milik sistem, `paid_amount` = `grand_total`, `id` = invoice yang tersimpan |
| Konfirmasi ulang | Setelah token valid, panggil `GET /v2/invoices/{id}` untuk memastikan status sebelum mengubah order |
| Idempotensi | Simpan payload di `payment_webhook_logs` dengan unik (`provider`, `event_id` = invoice id, `status`); callback yang sudah selesai diproses dibalas 200 tanpa diproses ulang; yang belum selesai diproses lagi |
| Callback tertunda | Callback sah yang job-nya hilang atau gagal dicoba lagi tiap 5 menit selama 3 hari (`payments:retry-callbacks`). Selama kabar `PAID` belum selesai diproses, order baru ditutup 25 menit setelah batas bayar |
| Perlu dicek admin | Dibayar setelah order ditutup, jumlah berbeda, tidak dikonfirmasi Xendit, atau gagal diproses → email ke admin pemroses order; uang dikembalikan manual lewat dashboard Xendit |
| Pembatalan | Pembeli membatalkan / scheduler `ExpireUnpaidOrders` → panggil API expire invoice agar link bayar mati |

**Pemetaan status**

| Status invoice Xendit | Aksi di sistem |
| --- | --- |
| `PAID`, `SETTLED` | Payment `paid` → Order `paid` → stok final dikurangi → job buat resi JNE |
| `PENDING` | Tidak ada perubahan (masih `pending_payment`) |
| `EXPIRED` | Payment `expired` → Order `expired` → reservasi stok dilepas |

Callback diproses di queue `payments`; endpoint hanya memverifikasi token, menyimpan, lalu membalas 200 dalam < 1 detik. Acuan: [Xendit — Create a Checkout Page via API](https://docs.xendit.co/create-a-checkout-page-via-api), [xendit-php InvoiceApi](https://github.com/xendit/xendit-php/blob/master/docs/InvoiceApi.md), [panduan callback invoice](https://help.xendit.co/hc/en-us/articles/360031932552-How-to-set-invoice-callback-customize-invoice-from-the-dashboard). Xendit juga punya Payments API yang lebih baru; Invoice API dipilih untuk MVP karena halaman bayarnya sudah jadi.

## 6. Shipping — Integrasi JNE (FR-12)

Modul Shipping mengekspos `ShippingProvider` (interface: `quote()`, `createShipment()`, `track()`) dengan implementasi pertama `JneProvider`; kurir lain di Fase 2 cukup menambah implementasi baru.

**Endpoint JNE yang dipakai**

API JNE untuk online shop memakai autentikasi `username` + `api_key` (dari JNE saat onboarding) yang dikirim sebagai form field POST. Host & port sandbox/production diberikan JNE; simpan di `.env` (`JNE_BASE_URL`, `JNE_USERNAME`, `JNE_API_KEY`, `JNE_BRANCH`, `JNE_CUST_NO`, `JNE_ORIGIN_CODE`).

| Fungsi | Endpoint (path) | Parameter utama | Data respons yang dipakai |
| --- | --- | --- | --- |
| Cek tarif | `/tracing/api/pricedev` | `from` (kode asal), `thru` (kode tujuan), `weight` (kg) | `service_code`, `service_display`, `price`, `etd_from`, `etd_thru` |
| Generate resi | `/tracing/api/generatecnote` | `OLSHOP_BRANCH`, `OLSHOP_CUST`, `OLSHOP_ORDERID`, data pengirim & penerima, `OLSHOP_ORIG`, `OLSHOP_DEST`, `OLSHOP_SERVICE`, `OLSHOP_WEIGHT`, `OLSHOP_QTY`, `OLSHOP_GOODSDESC`, `OLSHOP_GOODSVALUE`, `OLSHOP_INS_FLAG`, `OLSHOP_COD_FLAG` | `cnote_no` (nomor resi/AWB) |
| Tracking | `/tracing/api/list/v1/cnote/{AWB}` | AWB | `cnote.pod_status`, `cnote.cnote_pod_date`, `history[]` (`date`, `desc`) |
| Kode lokasi | Daftar kode asal/tujuan dari JNE (file atau endpoint) | — | Diimpor ke tabel `shipping_locations` |

Path di atas sesuai [dokumentasi API JNE yang dipublikasikan pihak ketiga](https://documentation.onindonesia.id/books/jne-api/chapter/onmarket-ondelivery/export/html) dan wrapper open-source; nama field persis wajib dicocokkan dengan dokumen resmi yang diterima dari JNE.

**Aturan bisnis**

- Kode tujuan diambil dari kecamatan alamat (tabel `shipping_locations`), tidak pernah dari teks bebas.
- Layanan yang ditawarkan dibatasi whitelist di config (mis. `REG`, `YES`, `OKE`); layanan tanpa tarif disembunyikan.
- Cache tarif di Redis: key `jne:tariff:{asal}:{tujuan}:{kg}`, TTL 12 jam. Timeout HTTP 5 dtk, retry 2× dengan jeda 200/500 ms.
- Jika JNE gagal saat checkout dan tidak ada cache: tampilkan pesan “ongkir belum bisa dihitung, coba lagi”; checkout diblokir (jangan pakai ongkir tebakan).
- Ongkir yang dipilih disimpan sebagai snapshot di `shipments` (`service_code`, `cost`, `etd`) dan tidak dihitung ulang setelah order dibuat.

**Job & jadwal**

| Job | Pemicu | Perilaku |
| --- | --- | --- |
| `CreateJneAwbJob` | Event `OrderPaid` | Unik per order (`ShouldBeUnique`), retry 5× backoff 1, 5, 15, 60, 180 menit. Sukses → simpan AWB, status `awb_created`. Gagal total → notifikasi admin, admin bisa input resi manual |
| `PrintShippingLabel` | Admin gudang klik cetak | PDF label A6 (barcode Code128 AWB, pengirim, penerima, layanan, berat, isi), disimpan di S3 |
| `SyncJneTrackingJob` | Scheduler tiap 2 jam | Ambil shipment berstatus `shipped`/`in_transit`, panggil tracking, simpan event baru ke `shipment_trackings`, update status |
| `AutoCompleteOrders` | Scheduler harian | Order `delivered` > 3 hari tanpa komplain → `completed` |

**Pemetaan status tracking**: AWB terbit → `awb_created`; ada history pertama dari JNE → `in_transit`; `pod_status = DELIVERED` → `delivered`; status retur/gagal kirim → `delivery_failed` (perlu tindakan CS).

## 7. Order — State Machine (FR-13)

Status order dikelola oleh satu kelas `OrderStateMachine` di modul Order; setiap transisi dicatat di `order_status_histories` (dari, ke, oleh siapa, alasan, waktu).

&#91;embedded content: state machine status order · 9 status\]

| Aturan | Detail |
| --- | --- |
| Siapa boleh mengubah | `paid` hanya oleh callback Xendit yang tervalidasi; `shipped`/`delivered` oleh modul Shipping; `cancelled` oleh pembeli (hanya saat `pending_payment`) atau admin |
| Efek samping | `expired`/`cancelled` dari `pending_payment` → lepas reservasi stok; `cancelled` dari `paid` → stok dikembalikan (ledger `in`) + tandai perlu refund |
| Transisi tidak valid | Lempar `InvalidOrderTransition` → HTTP 409 |
| Konkurensi | Transisi memakai `UPDATE … WHERE status = :from` (optimistic) sehingga dua proses tidak bisa memindahkan status yang sama dua kali |

## 8. Panel Admin & Matriks RBAC (FR-02, FR-17, FR-20)

Panel admin berada di `/admin` (guard terpisah dari pembeli), wajib 2FA (TOTP), sesi habis setelah 30 menit tidak aktif, dan setiap aksi tulis tercatat di audit log.

| Permission | Super Admin | Admin Katalog | Admin Order/CS | Staf Gudang |
| --- | --- | --- | --- | --- |
| Kelola produk, varian, kategori, size chart | ✓ | ✓ | — | — |
| Ubah harga & harga coret | ✓ | ✓ | — | — |
| Penyesuaian stok (stock opname, barang masuk) | ✓ | — | — | ✓ |
| Lihat & proses order | ✓ | — | ✓ | lihat saja |
| Batalkan order | ✓ | — | ✓ | — |
| Lihat arsip order (akun pembeli sudah dihapus) | ✓ | — | — | — |
| Cetak label, tandai “diserahkan ke JNE” | ✓ | — | ✓ | ✓ |
| Input resi manual (fallback) | ✓ | — | ✓ | — |
| Voucher & promo | ✓ | — | — | — |
| Banner & halaman CMS | ✓ | ✓ | — | — |
| Laporan penjualan & ekspor CSV | ✓ | — | lihat saja | — |
| Kelola user admin & role | ✓ | — | — | — |
| Lihat audit log | ✓ | — | — | — |
| Pengaturan integrasi (JNE, payment) | ✓ | — | — | — |
| Akun reseller & harga reseller | ✓ | atur harga saja | setujui akun saja | — |

**Akun admin** (menu Pengguna, hanya Super Admin):
- Staf baru membuat kata sandinya sendiri lewat link email (24 jam, sekali pakai). Satu akun punya satu peran.
- Akun tidak dihapus, hanya dinonaktifkan, supaya riwayat di audit log tetap lengkap.
- Sesi admin langsung berakhir bila akunnya dinonaktifkan, kata sandinya diganti, atau 2FA-nya direset.
- Tidak ada yang bisa mengubah peran, menonaktifkan, atau mereset 2FA akunnya sendiri; dengan begitu selalu tersisa satu Super Admin.

**Halaman admin utama**: Dashboard (penjualan hari ini, order perlu diproses, stok menipis, resi gagal) · Produk · Stok · Order (filter per status, aksi massal cetak label) · Pengiriman (resi gagal, tracking bermasalah) · Voucher · CMS · Laporan · Pengguna & Role · Audit Log · Pengaturan.

## 9. Notifikasi, Queue & Scheduler (FR-15)

Semua pekerjaan yang memanggil layanan luar atau mengirim email berjalan di queue Redis (Horizon), tidak di request HTTP.

| Queue | Isi | Prioritas |
| --- | --- | --- |
| `payments` | Proses webhook payment | Tinggi |
| `shipping` | Generate resi, sinkron tracking, cetak label | Tinggi |
| `notifications` | Email (dan WhatsApp di Fase 2) | Sedang |
| `default` | Resize gambar (ekspor CSV laporan dialirkan langsung saat diunduh, maks. 366 hari) | Rendah |

| Email ke pembeli | Pemicu (event) |
| --- | --- |
| Verifikasi email & reset password | Registrasi / permintaan reset |
| Menunggu pembayaran (berisi batas waktu & link bayar) | `OrderPlaced` |
| Pembayaran diterima | `OrderPaid` |
| Pesanan dikirim + nomor resi JNE + link lacak | `ShipmentAwbCreated` |
| Pesanan diterima / minta ulasan | `ShipmentDelivered` |
| Pesanan dibatalkan / kedaluwarsa | `OrderCancelled`, `OrderExpired` |

| Jadwal (scheduler) | Frekuensi |
| --- | --- |
| `ExpireUnpaidOrders` (lepas reservasi stok) | Tiap 5 menit |
| `payments:retry-callbacks` (callback Xendit yang belum selesai) | Tiap 5 menit |
| `payments:prune-callbacks` (callback bertoken salah > 90 hari) | Harian |
| `SyncJneTrackingJob` | Tiap 2 jam |
| `AutoCompleteOrders` | Harian 01:00 WIB |
| `customers:delete-scheduled` (hapus akun yang masa tunggunya habis) | Tiap jam |
| `orders:erase-expired-personal-data` (arsip order > 10 tahun) | Harian 02:00 WIB |
| `LowStockDigest` ke admin | Harian 07:00 WIB |
| `cart:prune-expired` (keranjang tamu > 30 hari) | Mingguan |
| `logs:prune` (log aplikasi dan job gagal > 90 hari) | Harian 02:40 UTC |
| `RetryFailedAwb` (ringkasan resi gagal) | Tiap jam |

### Hapus akun (NFR-10, UU PDP)

1. Pembeli meminta link konfirmasi lewat email, lalu menekan tombol hapus. Ditolak selama ada order berjalan atau komplain terbuka.
2. Akun langsung nonaktif selama **3 hari**: pembeli hanya bisa masuk untuk membatalkan atau keluar, di perangkat mana pun.
3. Setelah 3 hari, data akun dihapus atau dianonimkan **permanen** (bukan soft delete) dan pembeli diberi tahu lewat email.
4. Order pembeli itu **diarsipkan**: hilang dari daftar admin dan hanya bisa dibuka Super Admin, tetapi tetap dihitung di laporan penjualan.
   - Pernah dibayar: data pribadinya dihapus setelah 10 tahun sejak akhir tahun pembayaran (UU KUP Pasal 28 ayat 11).
   - Tidak pernah dibayar: data pribadinya langsung dihapus.

## 10. Route & Endpoint Utama

Halaman storefront dan admin adalah route web Inertia (render Svelte); interaksi dinamis dan integrasi memakai JSON API `/api/v1` yang juga siap dipakai aplikasi mobile kelak.

| Method | Path | Modul | Auth | Keterangan |
| --- | --- | --- | --- | --- |
| GET | `/` , `/c/{category}` , `/p/{slug}` , `/search` | Catalog, Search | Publik | Halaman Inertia SSR |
| GET | `/api/v1/products` | Catalog | Publik | List + filter + paginasi |
| GET | `/api/v1/products/{slug}` | Catalog | Publik | Detail, varian, stok tersedia, size chart |
| GET/POST/PATCH/DELETE | `/api/v1/cart` , `/api/v1/cart/items/{id}` | Cart | Tamu/member | Kelola keranjang |
| GET | `/api/v1/locations?q=` | Shipping | Member | Cari kecamatan + kode JNE |
| POST | `/api/v1/shipping/quotes` | Shipping | Member | Body: `address_id`; server ambil item dari keranjang, hitung berat |
| POST | `/api/v1/checkout` | Checkout | Member | Header `Idempotency-Key`; buat order + transaksi payment |
| GET | `/api/v1/orders` , `/api/v1/orders/{ulid}` | Order | Member (pemilik) | Riwayat & detail order |
| GET | `/api/v1/orders/{ulid}/tracking` | Shipping | Member (pemilik) | Riwayat tracking JNE |
| POST | `/api/v1/orders/{ulid}/cancel` | Order | Member (pemilik) | Hanya saat `pending_payment` |
| POST | `/api/v1/webhooks/xendit/invoice` | Payment | x-callback-token | Callback invoice Xendit (PAID/EXPIRED) |
| CRUD | `/admin/products` , `/admin/variants` , `/admin/categories` | Catalog | Admin + permission | Inertia |
| POST | `/admin/inventory/adjustments` | Inventory | Admin + permission | Penyesuaian stok + alasan |
| POST | `/admin/orders/{id}/awb` , `/admin/orders/labels` | Shipping | Admin + permission | Buat ulang resi, cetak label massal |
| GET | `/admin/reports/sales` | Report | Admin + permission | Ringkasan + ekspor CSV |
| GET | `/health` | Shared | Internal | DB, Redis, queue |
| POST | /api/v1/reseller/applications | Customer | Member | Ajukan akun reseller |
| GET/PATCH | /admin/resellers | Customer | Admin + permission | Setujui, tolak, atau cabut status reseller |
| CRUD | /admin/products/{id}/group-prices | Catalog | Admin + permission | Harga reseller per varian dan tier jumlah |

Rate limit: login 5/menit per IP+email dan 60/menit per IP (admin 20/menit per IP), checkout 10/menit per user, quotes 30/menit per user, API publik 120/menit per IP.

## 11. Acceptance Criteria Utama

Setiap kriteria di bawah menjadi minimal satu Feature test (Pest) sebelum kodenya ditulis, sesuai alur TDD.

| ID | Given | When | Then |
| --- | --- | --- | --- |
| AC-01 | Varian “Mukena Hitam L” stok tersedia 1, dua pembeli checkout bersamaan | Kedua request `POST /checkout` diproses | Hanya satu order dibuat; yang lain 422 `INSUFFICIENT_STOCK`; `reserved` = 1 |
| AC-02 | Order `pending_payment` dengan reservasi 2 item | Batas waktu bayar terlewati dan scheduler berjalan | Order `expired`, `reserved` kembali 0, ledger `release` tercatat |
| AC-03 | Client mengirim `unit_price` atau `shipping_cost` di body checkout | Request diproses | Nilai dari client diabaikan; total dihitung dari DB & JNE |
| AC-04 | Callback Xendit dengan header x-callback-token salah atau kosong | Endpoint dipanggil | 403, order tidak berubah, percobaan dicatat |
| AC-05 | Webhook `PAID` valid diterima dua kali | Keduanya diproses | Order `paid` sekali; hanya satu `CreateJneAwbJob` dijalankan |
| AC-06 | Order `paid`, API JNE mengembalikan error | `CreateJneAwbJob` berjalan | Job dijadwalkan ulang dengan backoff; setelah 5× gagal admin mendapat notifikasi |
| AC-07 | Alamat di kecamatan dengan kode JNE valid, keranjang 1,2 kg | Pembeli minta ongkir | Tarif dihitung untuk 2 kg; respons kedua dalam 12 jam diambil dari cache |
| AC-08 | Pembeli A login | A membuka `/api/v1/orders/{ulid}` milik pembeli B | 404 (tidak membocorkan keberadaan order) |
| AC-09 | Admin Katalog login | Membuka `/admin/vouchers` | 403 |
| AC-10 | Tracking JNE mengembalikan `pod_status = DELIVERED` | `SyncJneTrackingJob` berjalan | Shipment `delivered`, email “pesanan diterima” terkirim satu kali |
| AC-11 | Login gagal 5× dalam 1 menit | Percobaan ke-6 | 429, percobaan berikutnya ditolak sampai jeda habis |
| AC-12 | Produk `draft` | Pembeli membuka `/p/{slug}` | 404 |
| AC-13 | Akun reseller aktif; produk harga retail Rp150.000, tier reseller Rp120.000 (≥ 1 pcs) dan Rp110.000 (≥ 12 pcs) | Reseller checkout 12 pcs campuran ukuran | unit\_price = 110.000; order\_items.price\_group = reseller |
| AC-14 | Pengajuan reseller masih pending | Pembeli membuka produk dan checkout | Harga yang tampil dan dibayar = harga retail |
| AC-15 | Tamu dengan 2 item di keranjang | Membuka halaman checkout | Diarahkan ke login; setelah login keranjang tergabung dan checkout berlanjut |

## 12. Harga Reseller (FR-21)

Reseller adalah pelanggan yang grupnya diubah dari `retail` ke `reseller` setelah disetujui admin; harga reseller hanya berlaku saat akun itu login dan berstatus aktif.

**Alur akun reseller**

1. Pelanggan login mengisi form pengajuan: nama toko, kota, link toko online/media sosial, perkiraan pembelian per bulan.
2. Status `pending` → admin menyetujui (`approved`) atau menolak (`rejected`) dengan alasan; pelanggan mendapat email.
3. Disetujui → `customers.customer_group_id` = reseller. Admin bisa mencabut kapan saja (kembali ke retail).

**Aturan harga**

| Aturan | Detail |
| --- | --- |
| Sumber harga | Tabel `variant_group_prices` (varian, grup, `min_qty`, harga). Tanpa baris untuk grup reseller → pakai harga retail |
| Pemilihan tier | Ambil tier dengan `min_qty` terbesar yang ≤ jumlah. Jumlah dihitung per produk (gabungan semua ukuran & warna produk itu), sesuai kebiasaan grosir “boleh campur ukuran” |
| Validasi admin | Harga reseller ≤ harga retail; `min_qty` unik per (varian, grup) |
| Tampilan | Reseller melihat harga reseller + tabel tier di halaman produk; pembeli retail tidak pernah menerima data harga reseller dari API |
| Cache | Cache halaman/API produk dibedakan per grup pelanggan |
| Voucher | Voucher retail tidak berlaku untuk reseller kecuali voucher ditandai berlaku untuk reseller |
| Snapshot | `order_items.price_group` dan `unit_price` disimpan saat checkout |

Perhitungan jumlah per produk (bukan per SKU) dan minimal belanja reseller masih asumsi; ubah di config bila kebijakan toko berbeda.
