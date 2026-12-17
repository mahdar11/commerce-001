# ERD — Desain Database

## 1. Konvensi Database

Satu database PostgreSQL 16 dengan 40 tabel domain yang dimiliki 12 modul (di luar tabel bawaan Laravel seperti `jobs`, `sessions`, `cache`); setiap tabel punya satu modul pemilik, dan hanya modul itu yang boleh menulis ke tabelnya.

| Aspek | Aturan |
| --- | --- |
| Nama tabel | `snake_case` jamak, Bahasa Inggris (`product_variants`). Kepemilikan modul dicatat di kamus data, bukan di prefix |
| Primary key | `id bigint generated always as identity`; tabel yang tampil di URL/API punya kolom `ulid char(26)` unik |
| Foreign key | `<tabel_tunggal>_id`, selalu dengan constraint FK + indeks. Antar-modul tetap FK di DB, tetapi di kode hanya diakses lewat contract modul pemilik |
| Uang | `bigint` rupiah, dengan `CHECK (kolom >= 0)` |
| Status | `varchar(32)` + `CHECK (status IN (...))`, dipetakan ke PHP backed enum (lebih mudah dimigrasi daripada tipe `ENUM` PostgreSQL) |
| Waktu | `created_at`, `updated_at` `timestamptz`; `deleted_at` (soft delete) hanya untuk `products`, `product_variants`, `customers`, `vouchers` |
| Data fleksibel | `jsonb` untuk snapshot (alamat di order, respons API JNE/Xendit, size chart) |
| Snapshot | Order menyimpan salinan nama produk, SKU, harga, alamat, ongkir — tidak bergantung pada tabel master yang bisa berubah |
| Ekstensi | `pg_trgm`, `unaccent` (pencarian), `citext` (email case-insensitive) |

## 2. Diagram ERD

Pusat model data adalah `product_variants` (SKU): stok, keranjang, dan item order semuanya mengacu ke varian, bukan ke produk.

```mermaid
erDiagram
    categories ||--o{ categories : "parent"
    categories ||--o{ products : "has"
    brands |o--o{ products : "has"
    size_charts |o--o{ products : "used by"
    products ||--|{ product_variants : "has"
    products ||--o{ product_images : "has"
    product_variants |o--o{ product_images : "color photo"
    attributes ||--|{ attribute_values : "has"
    product_variants ||--|{ variant_attribute_values : "has"
    attribute_values ||--o{ variant_attribute_values : "used in"
    product_variants ||--o{ variant_group_prices : "tier price"
    customer_groups ||--o{ variant_group_prices : "for group"

    product_variants ||--|| inventory_stocks : "stock"
    product_variants ||--o{ stock_movements : "ledger"
    product_variants ||--o{ stock_reservations : "reserved"
    orders ||--o{ stock_reservations : "holds"

    customer_groups ||--o{ customers : "retail or reseller"
    customers ||--o{ reseller_applications : "applies"
    customers ||--o{ customer_addresses : "has"
    shipping_locations ||--o{ customer_addresses : "district"
    customers ||--o{ wishlist_items : "has"
    products ||--o{ wishlist_items : "in"

    customers |o--o{ carts : "owns"
    carts ||--o{ cart_items : "has"
    product_variants ||--o{ cart_items : "in"

    customers ||--o{ orders : "places"
    orders ||--|{ order_items : "has"
    product_variants ||--o{ order_items : "sold as"
    orders ||--o{ order_status_histories : "history"
    vouchers |o--o{ orders : "applied"
    vouchers ||--o{ voucher_redemptions : "used"
    orders ||--o| voucher_redemptions : "redeems"

    orders ||--o{ payments : "Xendit invoice"
    payments ||--o{ payment_webhook_logs : "callbacks"
    orders ||--o| shipments : "shipped by"
    shipping_locations ||--o{ shipments : "destination"
    shipments ||--o{ shipment_trackings : "events"

    admin_users }o--o{ roles : "model_has_roles"
    roles }o--o{ permissions : "role_has_permissions"
    admin_users ||--o{ activity_logs : "causer"
    admin_users |o--o{ reseller_applications : "reviews"

    product_variants {
        bigint id PK
        bigint product_id FK
        varchar sku UK
        bigint price
        bigint compare_at_price
        int weight_g
        varchar status
    }
    variant_group_prices {
        bigint id PK
        bigint variant_id FK
        bigint customer_group_id FK
        int min_qty
        bigint price
    }
    inventory_stocks {
        bigint variant_id PK, FK
        int on_hand
        int reserved
        int low_stock_threshold
    }
    orders {
        bigint id PK
        char ulid UK
        varchar order_number UK
        bigint customer_id FK
        varchar status
        bigint subtotal
        bigint discount_total
        bigint shipping_cost
        bigint grand_total
        jsonb shipping_address
        timestamptz payment_expires_at
    }
    payments {
        bigint id PK
        bigint order_id FK
        varchar provider
        varchar external_id UK
        varchar invoice_url
        bigint amount
        varchar status
    }
    shipments {
        bigint id PK
        bigint order_id FK, UK
        varchar courier
        varchar service_code
        varchar origin_code
        varchar destination_code
        int weight_g
        bigint cost
        varchar awb_number UK
        varchar status
    }
```

Tabel bawaan paket spatie/laravel-permission (`model_has_permissions`) dan kolom lengkap tiap tabel ada di kamus data di bawah.

## 3. Kamus Data per Modul

Semua tabel memiliki `id`, `created_at`, `updated_at` kecuali disebut lain; kolom di bawah adalah kolom bisnis.

| Modul | Tabel | Kolom penting | Relasi / catatan |
| --- | --- | --- | --- |
| Identity | `admin_users` | name, email (citext, unik), password, two\_factor\_secret (terenkripsi), last\_login\_at, is\_active | Guard `admin` |
| Identity | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | name, guard\_name | Skema spatie/laravel-permission |
| Customer | `customers` | ulid, customer\_group\_id, name, email (citext, unik), phone, password, email\_verified\_at, google\_id, deletion\_scheduled\_at (masa tunggu hapus akun), deleted\_at | Guard `web` |
| Customer | `customer_addresses` | customer\_id, label, recipient\_name, phone, address\_line, shipping\_location\_id, postal\_code, is\_default | Maks 1 default per customer (partial unique index) |
| Customer | `wishlist_items` | customer\_id, product\_id | Unik (customer\_id, product\_id) |
| Shipping | `shipping_locations` | province, city, district, postal\_code, jne\_origin\_code, jne\_destination\_code | Diimpor dari data kode JNE; indeks trigram pada district + city |
| Catalog | `categories` | parent\_id, name, slug (unik), gender (`women`, `men`, `kids`, `unisex`), sort\_order, is\_active | Pohon kategori |
| Catalog | `brands` | name, slug, logo\_path | Opsional per produk |
| Catalog | `products` | ulid, category\_id, brand\_id, size\_chart\_id, name, slug (unik), description, material, care\_instructions, status, published\_at, search\_vector (tsvector), deleted\_at | Status `draft`/`active`/`archived` |
| Catalog | `product_variants` | product\_id, sku (unik), price, compare\_at\_price, weight\_g, barcode, status, deleted\_at | 1 baris = 1 kombinasi ukuran × warna |
| Catalog | `attributes` | code (`size`, `color`), name, type (`select`, `swatch`) |  |
| Catalog | `attribute_values` | attribute\_id, value, label, hex\_color, sort\_order | Mis. size=L, color=#000000 |
| Catalog | `variant_attribute_values` | variant\_id, attribute\_value\_id | PK gabungan; unik per (variant, attribute) |
| Catalog | `product_images` | product\_id, variant\_id (nullable, untuk foto per warna), path, thumb\_path (versi kecil), alt, sort\_order | Disimpan di S3 |
| Catalog | `size_charts` | name, unit (`cm`), columns (jsonb), rows (jsonb) | Dipakai banyak produk |
| Inventory | `inventory_stocks` | variant\_id (PK), on\_hand, reserved, low\_stock\_threshold, version | `CHECK (reserved <= on_hand AND reserved >= 0)` |
| Inventory | `stock_movements` | variant\_id, type (`in`,`out`,`reserve`,`release`,`adjust`), qty, reference\_type, reference\_id, note, admin\_user\_id | Append-only, tidak pernah di-update |
| Inventory | `stock_reservations` | order\_id, variant\_id, qty, status (`active`,`committed`,`released`), expires\_at | Unik (order\_id, variant\_id) |
| Cart | `carts` | customer\_id (nullable), token (unik), expires\_at | Tamu atau member |
| Cart | `cart_items` | cart\_id, variant\_id, qty | Unik (cart\_id, variant\_id); `CHECK (qty BETWEEN 1 AND 10)` |
| Promotion | `vouchers` | code (citext, unik), type (`fixed`,`percent`), value, max\_discount, min\_subtotal, quota, per\_customer\_limit, used\_count, for\_resellers, starts\_at, ends\_at, is\_active, deleted\_at | Kode voucher terhapus boleh dipakai lagi |
| Promotion | `voucher_categories` | voucher\_id, category\_id (PK gabungan) | Tanpa baris = semua kategori; kategori yang dipakai voucher tidak bisa dihapus |
| Promotion | `voucher_redemptions` | voucher\_id, customer\_id, order\_id (unik), discount\_amount, status (`used`,`released`) | Dikembalikan (`released`) bila order expired atau dibatalkan sebelum bayar |
| Order | `orders` | ulid, order\_number (unik), customer\_id, voucher\_id, voucher\_code (snapshot), status, subtotal, discount\_total, shipping\_cost, insurance\_cost, grand\_total, total\_weight\_g, shipping\_address (jsonb), notes, payment\_expires\_at, paid\_at, cancelled\_at, cancel\_reason, archived\_at (akun pembeli dihapus), personal\_data\_erased\_at | Snapshot penuh |
| Order | `order_items` | order\_id, variant\_id, product\_name, variant\_label, sku, unit\_price, price\_group (retail/reseller), qty, line\_total, weight\_g | Snapshot saat checkout |
| Order | `order_status_histories` | order\_id, from\_status, to\_status, actor\_type, actor\_id, reason | Append-only |
| Payment | `payments` | order\_id, provider (`xendit`), method, external\_id (= invoice id Xendit), invoice\_url, amount, status, paid\_at, expires\_at, raw\_response (jsonb) | Satu order bisa punya > 1 percobaan bayar |
| Payment | `payment_webhook_logs` | payment\_id, provider, event\_id (invoice id), status, token\_valid, payload (jsonb), processed\_at | Unik (provider, event\_id, status) |
| Shipping | `shipments` | order\_id (unik), courier (`jne`), service\_code, service\_name, origin\_code, destination\_code, weight\_g, cost, etd\_from, etd\_to, awb\_number (unik), status, label\_path, shipped\_at, delivered\_at, raw\_response (jsonb) |  |
| Shipping | `shipment_trackings` | shipment\_id, occurred\_at, code, description, location, raw (jsonb) | Unik (shipment\_id, occurred\_at, description) agar sinkron tidak duplikat |
| CMS | `banners` | title, image\_path, link\_url, position, starts\_at, ends\_at, sort\_order, is\_active |  |
| CMS | `pages` | slug (unik), title, body, meta\_title, meta\_description, is\_published | FAQ, kebijakan retur |
| Audit | `activity_logs` | causer\_type, causer\_id, subject\_type, subject\_id, event, properties (jsonb), ip\_address | Append-only, retensi 1 tahun |
| Shared | `idempotency_keys` | key, scope, customer\_id, request\_hash, response\_code, response\_body (jsonb), expires\_at | Unik (scope, customer\_id, key); TTL 24 jam |
| Customer | customer\_groups | code (unik: retail, reseller), name, requires\_approval, is\_default | Grup harga pelanggan; retail = default |
| Customer | reseller\_applications | customer\_id, store\_name, city, store\_url, monthly\_estimate, status (pending, approved, rejected, revoked), reviewed\_by (admin\_user\_id), reviewed\_at, note | Maks 1 pengajuan pending per customer (partial unique index) |
| Catalog | variant\_group\_prices | variant\_id, customer\_group\_id, min\_qty, price | Harga reseller bertingkat; unik (variant\_id, customer\_group\_id, min\_qty) |

## 4. Indeks, Constraint & Aturan Integritas

Aturan bisnis yang paling mahal bila dilanggar (stok, uang, duplikasi) dijaga di level database, bukan hanya di kode.

| Tabel | Indeks / constraint | Alasan |
| --- | --- | --- |
| `inventory_stocks` | `CHECK (on_hand >= 0 AND reserved >= 0 AND reserved <= on_hand)` | Mustahil overselling walau ada bug di aplikasi |
| `product_variants` | `UNIQUE (sku)`; indeks `(product_id, status)` | SKU unik global; query varian aktif per produk |
| `products` | GIN `(search_vector)`; GIN trigram `(name gin_trgm_ops)`; indeks `(category_id, status, published_at DESC)` | Pencarian & listing kategori |
| `orders` | `UNIQUE (order_number)`, `UNIQUE (ulid)`; indeks `(customer_id, created_at DESC)`, `(status, payment_expires_at)` | Riwayat pembeli; scheduler order kedaluwarsa |
| `orders` | `CHECK (grand_total = subtotal - discount_total + shipping_cost + insurance_cost)` | Total selalu konsisten |
| `payment_webhook_logs` | `UNIQUE (provider, event_id, status)` | Webhook ganda tidak diproses dua kali |
| `shipments` | `UNIQUE (order_id)`, `UNIQUE (awb_number)`; indeks `(status)` | Satu order satu kiriman (MVP); sinkron tracking |
| `shipment_trackings` | `UNIQUE (shipment_id, occurred_at, description)` | Sinkron berulang tidak menggandakan event |
| `customer_addresses` | Partial unique `(customer_id) WHERE is_default` | Hanya satu alamat utama |
| `vouchers` | `UNIQUE (code) WHERE deleted_at IS NULL`; `CHECK (used_count <= quota)` | Kuota tidak terlampaui saat promo ramai |
| `cart_items` | `UNIQUE (cart_id, variant_id)` | Tambah item yang sama = update qty |
| `stock_movements`, `order_status_histories`, `activity_logs` | Tanpa UPDATE/DELETE dari aplikasi (dicek di repository + test) | Jejak audit utuh |
| variant\_group\_prices | UNIQUE (variant\_id, customer\_group\_id, min\_qty); CHECK (min\_qty >= 1 AND price >= 0) | Satu harga per tier; aturan harga reseller ≤ retail dicek di aplikasi karena lintas tabel |

**Aturan penguncian**: reservasi stok memakai `SELECT … FROM inventory_stocks WHERE variant_id = ANY(:ids) ORDER BY variant_id FOR UPDATE` di dalam satu transaksi bersama pembuatan order; pemakaian voucher memakai `UPDATE vouchers SET used_count = used_count + 1 WHERE id = :id AND used_count < quota`.

## 5. Contoh DDL Tabel Kritis

DDL berikut menjadi acuan migration Laravel di masing-masing modul (`Modules/<Modul>/Database/migrations`).

```sql
CREATE EXTENSION IF NOT EXISTS citext;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- Catalog
CREATE TABLE product_variants (
  id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  product_id       bigint NOT NULL REFERENCES products(id),
  sku              varchar(64) NOT NULL UNIQUE,
  price            bigint NOT NULL CHECK (price >= 0),
  compare_at_price bigint CHECK (compare_at_price IS NULL OR compare_at_price > price),
  weight_g         integer NOT NULL CHECK (weight_g > 0),
  barcode          varchar(64),
  status           varchar(16) NOT NULL DEFAULT 'active'
                   CHECK (status IN ('active','inactive')),
  created_at       timestamptz NOT NULL DEFAULT now(),
  updated_at       timestamptz NOT NULL DEFAULT now(),
  deleted_at       timestamptz
);
CREATE INDEX product_variants_product_status_idx ON product_variants (product_id, status);

-- Inventory
CREATE TABLE inventory_stocks (
  variant_id          bigint PRIMARY KEY REFERENCES product_variants(id),
  on_hand             integer NOT NULL DEFAULT 0,
  reserved            integer NOT NULL DEFAULT 0,
  low_stock_threshold integer NOT NULL DEFAULT 3,
  version             integer NOT NULL DEFAULT 0,
  updated_at          timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT stock_non_negative CHECK (on_hand >= 0 AND reserved >= 0 AND reserved <= on_hand)
);

CREATE TABLE stock_reservations (
  id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  order_id    bigint NOT NULL REFERENCES orders(id),
  variant_id  bigint NOT NULL REFERENCES product_variants(id),
  qty         integer NOT NULL CHECK (qty > 0),
  status      varchar(16) NOT NULL DEFAULT 'active'
              CHECK (status IN ('active','committed','released')),
  expires_at  timestamptz NOT NULL,
  created_at  timestamptz NOT NULL DEFAULT now(),
  updated_at  timestamptz NOT NULL DEFAULT now(),
  UNIQUE (order_id, variant_id)
);
CREATE INDEX stock_reservations_active_idx ON stock_reservations (expires_at) WHERE status = 'active';

-- Order
CREATE TABLE orders (
  id                 bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  ulid               char(26) NOT NULL UNIQUE,
  order_number       varchar(32) NOT NULL UNIQUE,
  customer_id        bigint NOT NULL REFERENCES customers(id),
  voucher_id         bigint REFERENCES vouchers(id),
  status             varchar(32) NOT NULL DEFAULT 'pending_payment'
                     CHECK (status IN ('pending_payment','paid','processing','shipped',
                       'delivered','completed','delivery_failed','cancelled','expired')),
  subtotal           bigint NOT NULL CHECK (subtotal >= 0),
  discount_total     bigint NOT NULL DEFAULT 0 CHECK (discount_total >= 0),
  shipping_cost      bigint NOT NULL CHECK (shipping_cost >= 0),
  insurance_cost     bigint NOT NULL DEFAULT 0 CHECK (insurance_cost >= 0),
  grand_total        bigint NOT NULL CHECK (grand_total >= 0),
  total_weight_g     integer NOT NULL,
  shipping_address   jsonb NOT NULL,
  notes              varchar(500),
  payment_expires_at timestamptz NOT NULL,
  paid_at            timestamptz,
  cancelled_at       timestamptz,
  cancel_reason      varchar(255),
  created_at         timestamptz NOT NULL DEFAULT now(),
  updated_at         timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT orders_total_consistent
    CHECK (grand_total = subtotal - discount_total + shipping_cost + insurance_cost)
);
CREATE INDEX orders_customer_created_idx ON orders (customer_id, created_at DESC);
CREATE INDEX orders_status_expiry_idx ON orders (status, payment_expires_at);

CREATE TABLE order_items (
  id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  order_id      bigint NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  variant_id    bigint NOT NULL REFERENCES product_variants(id),
  product_name  varchar(255) NOT NULL,
  variant_label varchar(120) NOT NULL,   -- mis. "Hitam / L"
  sku           varchar(64)  NOT NULL,
  unit_price    bigint  NOT NULL CHECK (unit_price >= 0),
  qty           integer NOT NULL CHECK (qty > 0),
  line_total    bigint  NOT NULL CHECK (line_total = unit_price * qty),
  weight_g      integer NOT NULL
);

-- Shipping
CREATE TABLE shipments (
  id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  order_id         bigint NOT NULL UNIQUE REFERENCES orders(id),
  courier          varchar(16) NOT NULL DEFAULT 'jne',
  service_code     varchar(16) NOT NULL,          -- REG, YES, OKE
  service_name     varchar(64) NOT NULL,
  origin_code      varchar(16) NOT NULL,
  destination_code varchar(16) NOT NULL,
  weight_g         integer NOT NULL,
  cost             bigint  NOT NULL CHECK (cost >= 0),
  etd_from         smallint,
  etd_to           smallint,
  awb_number       varchar(32) UNIQUE,
  status           varchar(32) NOT NULL DEFAULT 'pending'
                   CHECK (status IN ('pending','awb_created','in_transit','delivered','delivery_failed')),
  label_path       varchar(255),
  shipped_at       timestamptz,
  delivered_at     timestamptz,
  raw_response     jsonb,
  created_at       timestamptz NOT NULL DEFAULT now(),
  updated_at       timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX shipments_status_idx ON shipments (status);
```

Tabel untuk harga reseller:

```sql
-- Customer
CREATE TABLE customer_groups (
  id                bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  code              varchar(32) NOT NULL UNIQUE,      -- retail, reseller
  name              varchar(64) NOT NULL,
  requires_approval boolean NOT NULL DEFAULT false,
  is_default        boolean NOT NULL DEFAULT false,
  created_at        timestamptz NOT NULL DEFAULT now(),
  updated_at        timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE reseller_applications (
  id               bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  customer_id      bigint NOT NULL REFERENCES customers(id),
  store_name       varchar(120) NOT NULL,
  city             varchar(80)  NOT NULL,
  store_url        varchar(255),
  monthly_estimate integer,
  status           varchar(16) NOT NULL DEFAULT 'pending'
                   CHECK (status IN ('pending','approved','rejected','revoked')),
  reviewed_by      bigint REFERENCES admin_users(id),
  reviewed_at      timestamptz,
  note             varchar(255),
  created_at       timestamptz NOT NULL DEFAULT now(),
  updated_at       timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX reseller_applications_one_pending
  ON reseller_applications (customer_id) WHERE status = 'pending';

-- Catalog
CREATE TABLE variant_group_prices (
  id                bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  variant_id        bigint NOT NULL REFERENCES product_variants(id) ON DELETE CASCADE,
  customer_group_id bigint NOT NULL REFERENCES customer_groups(id),
  min_qty           integer NOT NULL DEFAULT 1 CHECK (min_qty >= 1),
  price             bigint  NOT NULL CHECK (price >= 0),
  created_at        timestamptz NOT NULL DEFAULT now(),
  updated_at        timestamptz NOT NULL DEFAULT now(),
  UNIQUE (variant_id, customer_group_id, min_qty)
);

-- Kolom tambahan
ALTER TABLE customers   ADD COLUMN customer_group_id bigint NOT NULL REFERENCES customer_groups(id);
ALTER TABLE order_items ADD COLUMN price_group varchar(32) NOT NULL DEFAULT 'retail';
```
