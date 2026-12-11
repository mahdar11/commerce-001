# Toko Fashion — commerce-001

Toko online single-seller untuk fashion. Dibangun sebagai **modular monolith**: satu aplikasi Laravel 12, tiap domain berada di `Modules/<Nama>`.

- Desain lengkap: [`docs/PRD.md`](docs/PRD.md), [`docs/FSD.md`](docs/FSD.md), [`docs/ERD.md`](docs/ERD.md)
- Aturan kerja dan keputusan final: [`CLAUDE.md`](CLAUDE.md)

## Stack

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP 8.4, Laravel 12, Fortify (login + 2FA), spatie/laravel-permission, Horizon |
| Frontend | Inertia.js v2, Svelte 5, Tailwind CSS 4, Vite 7, SSR |
| Data | PostgreSQL 16 (`citext`, `pg_trgm`, `unaccent`), Redis 7 |
| Kualitas | Pest 4 (+ arch test), Larastan level 8, Pint, ESLint, svelte-check, Vitest |

## Menjalankan secara lokal

Prasyarat: PHP 8.4 dengan `pdo_pgsql`, `redis`, `intl`, `mbstring`, `bcmath`, `zip`, `sodium`; Composer 2; Node 22; PostgreSQL 16 dengan ekstensi `citext`, `pg_trgm`, `unaccent`; Redis 7.

Di macOS dengan Homebrew:

```bash
brew install postgresql@16 redis
brew services start postgresql@16
brew services start redis
```

Buat role dan database (sekali saja; lewati perintah yang error karena sudah ada):

```bash
createuser -s shop
psql -d postgres -c "ALTER USER shop WITH PASSWORD 'secret';"
psql -d postgres -c "CREATE DATABASE shop OWNER shop;"
psql -d postgres -c "CREATE DATABASE shop_test OWNER shop;"
psql -d shop -c "CREATE EXTENSION IF NOT EXISTS citext; CREATE EXTENSION IF NOT EXISTS pg_trgm; CREATE EXTENSION IF NOT EXISTS unaccent;"
psql -d shop_test -c "CREATE EXTENSION IF NOT EXISTS citext; CREATE EXTENSION IF NOT EXISTS pg_trgm; CREATE EXTENSION IF NOT EXISTS unaccent;"
```

Lalu jalankan proyek:

```bash
cp .env.example .env
composer install
npm ci
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link   # foto produk di disk "public" disajikan dari /storage
npm run build
php artisan serve
```

Opsional, untuk SSR halaman storefront (di terminal terpisah):

```bash
php artisan inertia:start-ssr
```

Konfigurasi default di `.env.example` mengarah ke PostgreSQL di `127.0.0.1:5432` (database `shop`, user `shop`) dan Redis di `127.0.0.1:6379`.

### Akun admin pertama

`db:seed` hanya menanam permission dan peran (`super-admin`, `catalog-admin`, `order-admin`, `warehouse-staff`). Super Admin pertama dibuat lewat tinker; akun berikutnya ditambah dari panel, menu **Pengguna**:

```bash
php artisan tinker
```

```php
$admin = Modules\Identity\Infrastructure\Models\AdminUser::create([
    'name' => 'Super Admin',
    'email' => 'admin@example.test',
    'password' => 'ganti-dengan-kata-sandi-kuat',
    'is_active' => true,
]);
$admin->assignRole('super-admin');
```

Login di `/admin/login`. Karena panel admin wajib 2FA (TOTP), admin baru diarahkan ke `/admin/two-factor/setup` untuk memindai QR dan mengonfirmasi kode sebelum masuk dasbor.

Staf yang ditambah lewat menu **Pengguna** membuat kata sandinya sendiri dari link email (24 jam, sekali pakai), jadi queue worker dan pengiriman email harus berjalan. Siapkan minimal dua Super Admin: seorang Super Admin tidak bisa mereset 2FA-nya sendiri bila ponselnya hilang.

### Login Google (pembeli)

Tombol **Masuk dengan Google** / **Daftar dengan Google** muncul di `/login` dan `/register` setelah `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` diisi; selama kosong, tombol disembunyikan dan `/auth/google` menjawab 404.

Menyiapkan kredensial di [Google Cloud Console](https://console.cloud.google.com/):

1. Buat (atau pilih) project, lalu buka **APIs & Services → OAuth consent screen**: tipe **External**, isi nama toko, email dukungan, logo (opsional), domain toko di *Authorized domains*, dan tautan kebijakan privasi. Scope cukup `openid`, `email`, `profile` (tidak perlu verifikasi Google).
2. Selama status **Testing**, hanya akun di daftar *Test users* yang bisa masuk. Tekan **Publish app** sebelum go-live.
3. **Credentials → Create credentials → OAuth client ID → Web application**. Di *Authorized redirect URIs* daftarkan URL persis:
   - lokal: `http://localhost:8000/auth/google/callback` (sesuaikan dengan `APP_URL`)
   - production: `https://domain-anda/auth/google/callback`
4. Salin Client ID dan Client secret ke `.env` (jangan di-commit). `GOOGLE_REDIRECT_URI` tidak perlu diisi bila callback-nya `APP_URL` + `/auth/google/callback`.

Aturan akun:

- Hanya email yang sudah diverifikasi Google yang diterima.
- Akun yang sudah tertaut dicari lewat id Google (`google_id`), jadi tetap cocok walau email Gmail-nya berubah.
- Email yang sudah terdaftar ditautkan otomatis. Bila email akun itu **belum terverifikasi**, kata sandinya diganti acak dan sesi "ingat saya" dicabut, supaya orang yang mendaftar duluan dengan email orang lain tidak bisa ikut masuk. Pemilik bisa membuat kata sandi baru lewat **Lupa kata sandi**.
- Akun baru dari Google langsung terverifikasi, grup retail, tanpa kata sandi yang diketahui (atur lewat **Lupa kata sandi** bila ingin masuk dengan email).
- Akun yang dihapus tidak dihidupkan lagi; email yang sudah tertaut ke akun Google lain ditolak.
- Keranjang tamu digabung seperti login biasa, dan pembeli kembali ke halaman sebelum login.

### Data kecamatan dan kode JNE

Alamat pembeli memilih kecamatan dari tabel `shipping_locations`, yang menentukan kode tujuan JNE. Data ini diimpor dari CSV (sumbernya file kode lokasi dari JNE) dan aman diimpor ulang:

```bash
php artisan shipping:import-locations /path/ke/lokasi-jne.csv
```

Header CSV: `province,city,district,postal_code,jne_destination_code` (kolom ke-6 `jne_origin_code` opsional). Baris yang tidak valid dilewati dan dilaporkan nomor barisnya.

Selama file resmi JNE belum ada, impor data contoh (15 kecamatan) untuk development:

```bash
php artisan shipping:import-locations Modules/Shipping/Database/data/dev-locations.csv
```

Kode di file ini sengaja palsu (`DEV00001` dst.) sehingga tidak tertukar dengan kode JNE asli. Jangan impor ke production; begitu file JNE diterima, impor file itu (baris dengan kecamatan yang sama diperbarui).

### Ongkir (JNE)

`POST /api/v1/shipping/quotes` menghitung ongkir dari berat keranjang + packing (`SHIPPING_PACKING_WEIGHT_G`, default 100 g) ke kecamatan alamat pembeli. Driver dipilih lewat `SHIPPING_DRIVER`:

| Driver | Kapan dipakai |
| --- | --- |
| `jne` (default) | Memanggil `pricedev` JNE. Wajib di production. Butuh `JNE_BASE_URL`, `JNE_USERNAME`, `JNE_API_KEY`, `JNE_ORIGIN_CODE`; tanpa itu ongkir ditolak dengan pesan "Ongkir belum bisa dihitung, coba lagi." |
| `flat` | Tarif tetap per kg dari `config/shipping.php`, tanpa memanggil JNE. Hanya untuk mencoba checkout di lokal; aplikasi menolak driver ini bila `APP_ENV=production`. |

Untuk lokal tanpa akun API JNE, tambahkan `SHIPPING_DRIVER=flat` di `.env`, lalu `php artisan config:clear`. Tarif JNE di-cache 12 jam (`jne:tariff:{asal}:{tujuan}:{kg}`).

**Resi otomatis.** Setelah order dibayar, `CreateJneAwbJob` di antrean `shipping` memanggil `generatecnote` JNE dan menyimpan nomor resi; pembeli melihatnya di halaman pesanan. Selain kredensial JNE (`JNE_BRANCH`, `JNE_CUST_NO` juga wajib), isi data pengirim di `.env`:

```
SHIPPING_SHIPPER_NAME=Toko Fashion
SHIPPING_SHIPPER_PHONE=0221234567
SHIPPING_SHIPPER_ADDRESS="Jl. Contoh No. 1, Kecamatan"
SHIPPING_SHIPPER_CITY=Bandung
SHIPPING_SHIPPER_ZIP=40111
```

Gangguan JNE diulang otomatis (1, 5, 15, 60, 180 menit). Bila tetap gagal, atau JNE menolak datanya, admin dengan izin input resi manual menerima email. Dengan `SHIPPING_DRIVER=flat`, resi tiruan berawalan `DEV` dibuat tanpa memanggil JNE.

### Pesanan selesai

Pesanan berstatus **Diterima** otomatis menjadi **Selesai** 3 hari setelah diterima (`order.auto_complete_days`). Pembeli lalu menerima email "Pesanan selesai". Scheduler menjalankan `orders:auto-complete` setiap hari pukul 01.00 WIB; untuk menjalankannya saat itu juga: `php artisan orders:auto-complete`.

**Komplain.** Selama 3 hari itu, pembeli bisa menekan **Ajukan komplain** di halaman pesanannya (`/account/orders/{ulid}`), memilih jenis masalah, lalu menceritakannya (`POST /api/v1/orders/{ulid}/complaint`). Admin dengan izin `orders.process` menerima email, dan pesanan muncul di tab **Komplain** di `/admin/orders`. Pesanan yang dikomplain tidak selesai otomatis. Setelah masalahnya beres, CS menulis penyelesaian lalu menutup pesanan; pembeli melihat catatan itu di halaman pesanannya. Retur dan refund menyusul di Fase 2.

### Invoice untuk pembeli

Setelah pesanan dibayar, halaman pesanan pembeli menampilkan **Unduh invoice (PDF)** (`GET /account/orders/{ulid}/invoice`). Invoice berukuran A4, dibuat saat diunduh dari snapshot pesanan, sehingga harga tetap sama walau katalog berubah. Isinya: nomor (sama dengan nomor pesanan), tanggal pesan dan bayar (WIB), metode bayar dari Xendit, alamat kirim, barang, ongkir, asuransi, diskon, dan total. Pesanan orang lain atau yang belum dibayar dijawab 404.

Identitas toko diambil dari `APP_NAME`, `MAIL_FROM_ADDRESS`, serta alamat dan telepon di `SHIPPING_SHIPPER_*`. Invoice ini bukan faktur pajak.

### Label pengiriman (A6)

Begitu resi terbit, admin gudang (izin `shipping.label`: Super Admin, Admin Order/CS, Staf Gudang) bisa mencetak label A6 berisi barcode Code128 nomor resi, layanan, kode tujuan, penerima, pengirim, isi paket, berat, dan asuransi. Nama barang tidak dicetak; isi paket memakai `SHIPPING_GOODS_DESCRIPTION`.

- Satu label: tombol **Cetak label A6** di halaman pesanan (`GET /admin/orders/{ulid}/label`).
- Massal: centang pesanan di daftar pesanan, lalu **Cetak label terpilih** (`POST /admin/orders/labels`, maksimal 50, satu halaman per pesanan).

Label satu pesanan disimpan di disk `SHIPPING_LABEL_DISK` (default `local`, yaitu `storage/app/private`) dan dipakai lagi saat dicetak ulang. Di production arahkan ke bucket S3 **privat**, karena label memuat alamat dan telepon pembeli. Ukuran kertas di dialog cetak: A6 (105 × 148 mm), skala 100%.

### Pelacakan paket (JNE)

Setelah admin menandai paket **diserahkan ke kurir**, scheduler menjalankan `SyncJneTrackingJob` tiap 2 jam (antrean `shipping`). Setiap kiriman yang masih berjalan ditanya ke JNE (`list/v1/cnote/{AWB}`); riwayatnya tampil di halaman pesanan pembeli dan admin (waktu dalam WIB).

| Status dari JNE | Kiriman | Order | Email |
| --- | --- | --- | --- |
| Ada riwayat pindai | Dalam perjalanan | Dikirim | — |
| `DELIVERED` | Diterima | Diterima | "Pesanan diterima" ke pembeli, sekali |
| Retur / gagal antar | Gagal kirim | Gagal kirim | ke admin order (izin `orders.process`) |

Resi yang belum dikenal JNE dibiarkan, dan JNE yang sedang gangguan dicoba lagi di putaran berikutnya. Untuk menjalankan sinkron saat itu juga, tanpa menunggu scheduler:

```bash
php artisan shipping:sync-tracking
```

Dengan `SHIPPING_DRIVER=flat`, pelacakan disimulasikan tanpa memanggil JNE. Patokannya waktu paket diserahkan: menit ke-0 diterima agen, menit ke-2 dibawa kurir, menit ke-5 diterima penerima. Jadi tandai pesanan **Dikirim** di admin, tunggu 5 menit, lalu jalankan perintah di atas.

### Pembayaran (Xendit)

Checkout membuat invoice lewat Xendit Invoice API dan mengembalikan `payment_url`. Isi di `.env` lokal (jangan di-commit), dari dashboard Xendit mode **Test**:

```
XENDIT_SECRET_KEY=xnd_development_...   # Settings → API Keys (Secret key, izin Money-in write)
XENDIT_CALLBACK_TOKEN=...               # Settings → Callbacks → Verification token
```

Tanpa `XENDIT_SECRET_KEY`, order tetap dibuat tetapi `payment_url` kosong dengan pesan "Link pembayaran belum bisa dibuat". Pembeli bisa meminta link lagi lewat `POST /api/v1/orders/{ulid}/payment`; invoice aktif dipakai ulang dan invoice baru hanya berlaku sampai batas bayar order.

**Callback.** Order hanya menjadi `paid` lewat callback Xendit yang tokennya cocok, lalu statusnya dikonfirmasi ulang ke `GET /v2/invoices/{id}`. Di dashboard Xendit, buka **Settings → Callbacks → Invoices**, isi URL `https://<domain>/api/v1/webhooks/xendit/invoice`, dan centang notifikasi untuk invoice kedaluwarsa. Untuk lokal, URL itu harus bisa dijangkau Xendit, misalnya lewat tunnel (ngrok/cloudflared).

Callback diproses di antrean `payments`, resi di `shipping`, dan email admin di `notifications` (Horizon memproses keempatnya, `default` terakhir). Order yang tidak dibayar dikedaluwarsakan oleh scheduler. Jadi di lokal jalankan juga:

```bash
php artisan horizon          # atau: php artisan queue:work --queue=payments,shipping,notifications,default
php artisan schedule:work    # orders:expire-unpaid tiap menit, tracking JNE tiap 2 jam, orders:auto-complete 01.00 WIB
```

### Mencoba alur belanja di lokal

1. Di `.env`: `SHIPPING_DRIVER=flat`, isi `XENDIT_SECRET_KEY` dan `XENDIT_CALLBACK_TOKEN` mode Test, lalu `php artisan config:clear`.
2. Impor kecamatan contoh (lihat di atas), lalu isi toko dengan data contoh:

   ```bash
   php artisan storage:link   # sekali saja, agar foto tampil
   php artisan db:seed --class=DemoStoreSeeder
   ```

   Seeder membuat 13 kategori, 12 produk aktif dengan varian ukuran × warna, stok, dan foto polos, serta akun pembeli `pembeli@example.test` yang sudah terverifikasi dan punya alamat. Password-nya dicetak di terminal dan dibuat ulang setiap seeder dijalankan. Seeder menolak berjalan di luar `APP_ENV=local`. Produk sendiri dibuat lewat `/admin/products`. Varian baru berstok 0; isi stoknya di `/admin/inventory` (menu **Stok**).
3. Jalankan `php artisan serve`, `php artisan horizon`, dan `php artisan schedule:work`.
4. Buka `/` (beranda), `/c/<slug-kategori>`, atau cari lewat kotak pencarian (`/search?q=`). Buka produk, pilih warna dan ukuran, tambah ke keranjang, lalu buka `/cart` → **Lanjut ke checkout**. Tamu diarahkan ke login/daftar (email wajib terverifikasi), keranjangnya digabung.
5. Di `/checkout` pilih alamat dan layanan JNE, lalu **Buat pesanan & bayar**: browser dibawa ke halaman bayar Xendit (Test). Setelah bayar, Xendit mengembalikan ke `/account/orders/<ulid>`.

Status order menjadi **Dibayar** hanya setelah callback Xendit masuk (butuh URL callback yang bisa dijangkau, lihat bagian Pembayaran). Tanpa tunnel, order tetap "Menunggu pembayaran" lalu kedaluwarsa setelah batas bayar.

### Stok

Menu **Stok** (`/admin/inventory`) untuk Super Admin dan Staf Gudang (izin `inventory.adjust`) menampilkan stok fisik, ditahan, dan tersedia per varian, dengan filter menipis (tersedia 1–3) dan habis, serta pencarian SKU atau nama produk. Per varian ada dua aksi, dan setiap perubahan tercatat di riwayat mutasi beserta nama admin:

- **Barang masuk** menambah stok fisik (mutasi `in`).
- **Stock opname** menyamakan stok fisik dengan hasil hitung (mutasi `adjust` berisi selisih dan alasan wajib). Ditolak bila hasil hitung lebih kecil dari stok yang ditahan pesanan belum dibayar, atau bila stok berubah sejak halaman dibuka.

### Katalog dan pencarian

Beranda menampilkan kategori, produk terbaru, dan terlaris (unit terjual 90 hari terakhir dari order yang sudah dibayar). Halaman kategori dan `/search` memakai filter yang sama: ukuran, warna, rentang harga, dan stok tersedia; pencarian menambah kategori dan gender. Filter tersimpan di URL, misalnya `/c/gamis?size=M,L&color=HTM&sort=price_asc`, 24 produk per halaman.

- Kata kunci dicocokkan ke nama dan kode produk (awal kata), nama kategori, awal SKU, dan salah ketik ringan pada nama (`pg_trgm`, misalnya "gamys" menemukan "Gamis").
- Filter dan urutan harga memakai harga retail. Harga di kartu produk tetap mengikuti akun yang login, jadi reseller melihat harga reseller.
- Menu kategori di header disimpan di cache dan diperbarui setiap kali kategori diubah di admin.

### Halaman informasi (kebijakan privasi, S&K)

Modul `Cms` menyimpan halaman statis di tabel `pages` (FR-16). Admin dengan izin `cms.manage` (Super Admin, Admin Katalog) mengelolanya di `/admin/pages` (menu **Halaman**). Halaman yang tayang ada di `/info/{slug}` dan muncul di footer toko.

- Isi ditulis dalam Markdown. HTML mentah dibuang dan tautan `javascript:` tidak dibuat saat dirender (T7).
- **Kebijakan Privasi** (`/info/kebijakan-privasi`) dan **Syarat & Ketentuan** (`/info/syarat-ketentuan`) sudah dibuat sebagai **draf** oleh migrasi. Isinya disesuaikan dengan cara kerja toko ini (Xendit, JNE, Google, komplain 3 hari). Bagian yang harus diisi pemilik toko ditandai `[ISI: …]`, dan halaman tidak bisa ditayangkan sebelum semua penanda itu diganti. Minta tinjauan konsultan hukum sebelum menayangkannya.
- Kedua halaman itu tidak bisa dihapus dan slug-nya tetap, karena dipakai di form daftar ("Dengan mendaftar, Anda menyetujui …") dan di pengaturan OAuth consent screen Google.

### Brand

Brand bersifat opsional per produk (FR-04). Admin dengan izin `catalog.manage` mengelolanya di `/admin/brands` (menu **Brand**): nama, slug, dan logo. Logo diperiksa seperti foto produk lalu disimpan sebagai WebP maksimal 400 px. Brand yang masih dipakai produk tidak bisa dihapus.

Pilih brand di form produk. Nama brand tampil di atas nama produk dan menaut ke `/b/{slug}`, halaman berisi produk brand itu dengan filter dan urutan yang sama seperti kategori. Pencarian juga mencocokkan nama brand.

### Wishlist

Pembeli yang login menekan **Wishlist** di halaman produk untuk menyimpannya, lalu melihat semuanya di `/account/wishlist` (menu **Wishlist** di header). Tamu yang menekan tombol itu diminta login dan setelahnya kembali ke produk yang sama.

- Disimpan per produk (bukan per ukuran/warna), maksimal 100 produk per akun.
- Harga di kartu mengikuti akun (retail atau reseller) dari `PriceResolver`; produk yang sudah tidak dijual disembunyikan, tetapi tetap tersimpan dan muncul lagi bila diaktifkan.
- API: `POST /api/v1/wishlist` (`{"product": "<slug>"}`) dan `DELETE /api/v1/wishlist/{slug}`, keduanya idempoten dan dibatasi 60 request/menit per akun.

### Audit log admin

Setiap aksi tulis di panel admin (POST/PUT/PATCH/DELETE ke `/admin/*`, termasuk login, logout, dan 2FA) dicatat di tabel `activity_logs`. Isinya: siapa, aksi (nama route), objek, input, hasil (berhasil, ditolak, tanpa izin), IP, dan waktu. Middleware `RecordAdminActivity` di modul `Audit` mencatatnya otomatis, jadi fitur admin baru ikut tercatat. Test gagal bila ada route tulis admin baru yang belum diberi nama aksi di `ActivityLabels`.

- Password, token, secret, API key, dan kode 2FA diganti `[disembunyikan]`; file hanya dicatat nama, ukuran, dan tipenya; teks panjang dipotong 500 karakter.
- Append-only: trigger PostgreSQL menolak UPDATE, dan DELETE hanya untuk catatan lebih dari 365 hari. `audit:prune` menghapusnya setiap hari pukul 02.30.
- Untuk harga dan stok, nilai **sebelum → sesudah** ikut dicatat: harga retail dan harga coret varian, tier harga reseller per varian, serta stok fisik saat barang masuk dan stock opname. Perubahan hanya disimpan bila aksinya berhasil. Modul lain melapor lewat kontrak `Modules\Audit\Domain\Contracts\AuditTrail`.
- Dilihat di `/admin/audit` (menu **Audit log**, hanya Super Admin), dengan filter admin, area, hasil, dan tanggal (WIB).

### Email ke pembeli

Modul `Notification` mengirim email transaksional dari antrean `notifications`: menunggu pembayaran (pesanan dibuat), pembayaran diterima, nomor resi JNE terbit, pesanan diterima, pesanan dibatalkan, dan batas bayar lewat. Tanpa worker antrean, email tidak terkirim. Di lokal tanpa Brevo, isinya bisa dilihat di `storage/logs/laravel.log`.

### Email development (Brevo)

Tanpa pengaturan apa pun, email ditulis ke `storage/logs/laravel.log` (`MAIL_MAILER=log`). Untuk mengirim sungguhan lewat Brevo:

1. Di Brevo, buka **Senders, Domains & Dedicated IPs** dan verifikasi alamat pengirim (cukup satu alamat email untuk development; untuk produksi verifikasi domain beserta DKIM/DMARC).
2. Buka **SMTP & API > SMTP**, buat **SMTP key**, dan catat SMTP login-nya.
3. Isi `.env` lokal (jangan di-commit):

   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp-relay.brevo.com
   MAIL_PORT=587
   MAIL_USERNAME=<SMTP login Brevo>
   MAIL_PASSWORD=<SMTP key>
   MAIL_FROM_ADDRESS=<alamat pengirim terverifikasi>
   ```

4. `php artisan config:clear`, lalu kirim email uji ke alamat Anda sendiri:

   ```bash
   php artisan tinker --execute "Mail::raw('Tes email dari toko.', fn (\$m) => \$m->to('alamat-anda@example.com')->subject('Tes Brevo'));"
   ```

Test otomatis dan CI selalu memakai mailer `array` (lihat `phpunit.xml`), jadi tidak pernah mengirim lewat Brevo. Paket gratis Brevo dibatasi sekitar 300 email per hari.

## Keamanan di production

- `APP_ENV=production` dan `APP_DEBUG=false`. Situs harus HTTPS: cookie login tidak dikirim lewat HTTP.
- Header keamanan dan CSP dipasang `app/Http/Middleware/SecurityHeaders.php`. CSP hanya mengizinkan script dari domain sendiri, jadi script pihak ketiga (analitik, piksel iklan, chat) harus ditambahkan ke sana dulu.
- Foto produk di S3/CDN: isi `AWS_URL`, supaya domainnya diizinkan CSP.
- Di belakang load balancer atau CDN: isi `TRUSTED_PROXIES` dengan IP-nya. Tanpa itu semua pengunjung terlihat memakai satu IP.
- Jangan ikutkan `public/hot` saat deploy: selama file itu ada, CSP dimatikan dan aset diambil dari server dev Vite.

## Perintah kualitas

Sama dengan yang dijalankan CI (`.github/workflows/ci.yml`):

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=8
./vendor/bin/pest --parallel
npm run lint && npm run check && npm run test
```

Tes memakai PostgreSQL asli (bukan SQLite) dengan database `shop_test`. `Http::preventStrayRequests()` aktif, sehingga JNE dan Xendit wajib di-fake.

## Struktur modul

```
Modules/<Nama>/
  Domain/           entity, value object, enum, event, contract
  Application/      action/use case, DTO
  Infrastructure/   model Eloquent, adapter (JNE, Xendit), job
  Http/             controller, middleware, route
  Database/         migration, factory, seeder
  Providers/        service provider modul
  Tests/            Unit, Feature
  resources/js/     halaman dan komponen Svelte milik modul
```

Batas modul dijaga oleh arch test di `tests/Arch/ArchitectureTest.php`: modul lain tidak boleh menyentuh `Infrastructure` modul lain, dan `Domain` tidak boleh bergantung pada HTTP atau Eloquent.

Modul yang sudah ada di Fase 0: `SharedKernel` (`Money`) dan `Identity` (login admin, 2FA, RBAC). Modul lain menyusul sesuai roadmap.
