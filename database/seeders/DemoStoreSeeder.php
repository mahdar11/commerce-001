<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\Application\Data\CategoryData;
use Modules\Catalog\Application\Data\ProductData;
use Modules\Catalog\Database\Seeders\CatalogAttributeSeeder;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductImage;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Catalog\Infrastructure\Services\CategoryEditor;
use Modules\Catalog\Infrastructure\Services\ProductActivator;
use Modules\Catalog\Infrastructure\Services\ProductEditor;
use Modules\Catalog\Infrastructure\Services\ProductImageManager;
use Modules\Catalog\Infrastructure\Services\ProductImageUploader;
use Modules\Catalog\Infrastructure\Services\SizeChartEditor;
use Modules\Catalog\Infrastructure\Services\VariantGenerator;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\Cms\Infrastructure\Services\BannerEditor;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Customer\Infrastructure\Services\AddressBook;
use Modules\Inventory\Domain\Contracts\ReceivesStock;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;
use RuntimeException;

/**
 * Data contoh untuk mencoba toko di lokal: kategori, 12 produk aktif dengan varian, stok, dan
 * satu foto asli per produk (foto stok bebas pakai di database/seeders/demo-photos, sumbernya di
 * SUMBER.md), tiga banner beranda yang menampilkan dan menautkan produknya (database/seeders/demo-banners),
 * serta satu akun pembeli terverifikasi dengan alamat dan beberapa pesanan selesai (agar rak "Terlaris" terisi).
 *
 *     php artisan db:seed --class=DemoStoreSeeder
 *
 * Semua data dibuat lewat service yang sama dengan panel admin (aturan aktivasi, stock ledger).
 * Aman dijalankan ulang: yang sudah ada dilewati; password pembeli contoh dibuat ulang setiap kali.
 * Menolak berjalan di luar APP_ENV=local agar akun dengan password yang tercetak di terminal
 * tidak pernah ada di staging atau production.
 */
final class DemoStoreSeeder extends Seeder
{
    public const BUYER_EMAIL = 'pembeli@example.test';

    /** slug => [nama, gender, slug induk, butuh size chart] */
    private const CATEGORIES = [
        'wanita' => ['Pakaian Wanita', 'women', null, true],
        'gamis' => ['Gamis', 'women', 'wanita', true],
        'blus' => ['Blus & Atasan', 'women', 'wanita', true],
        'pria' => ['Pakaian Pria', 'men', null, true],
        'kemeja' => ['Kemeja', 'men', 'pria', true],
        'kaos' => ['Kaos', 'men', 'pria', true],
        'busana-muslim' => ['Mukena & Busana Muslim', 'women', null, true],
        'mukena' => ['Mukena', 'women', 'busana-muslim', true],
        'jaket' => ['Jaket', 'unisex', null, true],
        'tas' => ['Tas', 'unisex', null, false],
        'sepatu-sandal' => ['Sepatu & Sandal', 'unisex', null, true],
        'sepatu' => ['Sepatu', 'unisex', 'sepatu-sandal', true],
        'sandal' => ['Sandal', 'unisex', 'sepatu-sandal', true],
    ];

    /** nama => [kolom, baris] */
    private const SIZE_CHARTS = [
        'Contoh: Gamis & Blus' => [['Ukuran', 'Lingkar dada', 'Panjang'], [['S', '96', '135'], ['M', '100', '137'], ['L', '106', '139'], ['XL', '112', '141']]],
        'Contoh: Atasan Pria' => [['Ukuran', 'Lingkar dada', 'Panjang'], [['S', '98', '70'], ['M', '104', '72'], ['L', '110', '74'], ['XL', '116', '76']]],
        'Contoh: Mukena' => [['Ukuran', 'Panjang atasan', 'Panjang bawahan'], [['All size', '120', '105']]],
        'Contoh: Jaket' => [['Ukuran', 'Lingkar dada', 'Panjang'], [['M', '108', '68'], ['L', '114', '70'], ['XL', '120', '72']]],
        'Contoh: Sepatu & Sandal' => [['Ukuran', 'Panjang kaki'], [['38', '24'], ['39', '24.7'], ['40', '25.3'], ['41', '26'], ['42', '26.7'], ['43', '27.3']]],
    ];

    /**
     * kode => [nama, kategori, size chart, warna, ukuran, harga, berat gram, harga coret, stok habis semua]
     *
     * @var array<string, array{0: string, 1: string, 2: string|null, 3: list<string>, 4: list<string>, 5: int, 6: int, 7: int|null, 8: bool}>
     */
    private const PRODUCTS = [
        'GMS-0001' => ['Gamis Katun Nadia', 'gamis', 'Contoh: Gamis & Blus', ['HTM', 'NVY', 'MCA'], ['S', 'M', 'L', 'XL'], 185_000, 550, 225_000, false],
        'GMS-0002' => ['Gamis Syari Aulia', 'gamis', 'Contoh: Gamis & Blus', ['HJU', 'MRN'], ['M', 'L', 'XL'], 245_000, 700, null, true],
        'BLS-0001' => ['Blus Linen Rania', 'blus', 'Contoh: Gamis & Blus', ['PTH', 'KRM', 'PNK'], ['S', 'M', 'L'], 129_000, 250, null, false],
        'KMJ-0001' => ['Kemeja Flanel Raka', 'kemeja', 'Contoh: Atasan Pria', ['MRH', 'NVY'], ['M', 'L', 'XL'], 159_000, 350, 189_000, false],
        'KMJ-0002' => ['Kemeja Oxford Bima', 'kemeja', 'Contoh: Atasan Pria', ['PTH', 'BRU'], ['S', 'M', 'L', 'XL'], 149_000, 300, null, false],
        'KAS-0001' => ['Kaos Polos Premium', 'kaos', 'Contoh: Atasan Pria', ['HTM', 'PTH', 'ABU'], ['S', 'M', 'L', 'XL'], 79_000, 200, null, false],
        'MKN-0001' => ['Mukena Bali Premium', 'mukena', 'Contoh: Mukena', ['PTH', 'KRM'], ['ALL'], 210_000, 600, null, false],
        'MKN-0002' => ['Mukena Travel Parasut', 'mukena', 'Contoh: Mukena', ['NVY', 'MRN'], ['ALL'], 145_000, 350, 175_000, false],
        'JKT-0001' => ['Jaket Denim Unisex', 'jaket', 'Contoh: Jaket', ['BRU', 'HTM'], ['M', 'L', 'XL'], 289_000, 800, null, false],
        'TAS-0001' => ['Tas Selempang Kanvas', 'tas', null, ['CKL', 'HTM'], ['ALL'], 119_000, 450, null, false],
        'SPT-0001' => ['Sepatu Sneakers Kanvas', 'sepatu', 'Contoh: Sepatu & Sandal', ['PTH', 'HTM'], ['38', '39', '40', '41', '42', '43'], 239_000, 900, null, false],
        'SDL-0001' => ['Sandal Jepit Kulit', 'sandal', 'Contoh: Sepatu & Sandal', ['CKL'], ['38', '39', '40', '41', '42'], 99_000, 400, null, false],
    ];

    /**
     * Banner beranda: slug kategori tujuan => judul (juga teks alternatif gambar). Gambarnya
     * demo-banners/{slug}.jpg, berisi foto produk kategori itu; sumber HTML-nya di demo-banners/sumber.
     */
    private const BANNERS = [
        'wanita' => 'Pakaian wanita: gamis dan blus untuk setiap hari',
        'pria' => 'Pakaian pria: kemeja dan kaos yang nyaman',
        'busana-muslim' => 'Mukena untuk di rumah dan bepergian',
    ];

    /**
     * Pesanan selesai milik pembeli contoh: berapa hari lalu => [kode produk => jumlah]. Totalnya
     * menentukan rak "Terlaris": GMS-0001 8, MKN-0001 6, KMJ-0002 5, SPT-0001 4, TAS-0001 3, SDL-0001 2.
     * Harus di dalam jendela 90 hari rak itu.
     */
    private const DEMO_SALES = [
        34 => ['GMS-0001' => 3, 'MKN-0001' => 2],
        21 => ['GMS-0001' => 2, 'KMJ-0002' => 2, 'SPT-0001' => 1],
        12 => ['GMS-0001' => 2, 'MKN-0001' => 2, 'TAS-0001' => 2, 'SDL-0001' => 1],
        6 => ['GMS-0001' => 1, 'MKN-0001' => 2, 'KMJ-0002' => 3, 'SPT-0001' => 3, 'TAS-0001' => 1, 'SDL-0001' => 1],
    ];

    /** Penanda pesanan contoh, agar seeder tidak membuatnya dua kali. */
    private const DEMO_ORDER_NOTE = 'Pesanan contoh dari DemoStoreSeeder.';

    private const DEMO_SHIPPING_COST = 18_000;

    /** Stok per varian bergiliran; 0 sengaja ada agar label "habis" terlihat. */
    private const STOCK_CYCLE = [10, 6, 0, 15, 4, 8, 12];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('DemoStoreSeeder hanya untuk development: jalankan dengan APP_ENV=local.');
        }

        $this->call(CatalogAttributeSeeder::class);

        $categories = $this->categories();
        $charts = $this->sizeCharts();
        $values = AttributeValue::query()->with('attribute')->get()->keyBy(fn (AttributeValue $v) => $v->attribute->code.':'.$v->value);

        $created = 0;
        $publishedAt = now()->subDays(count(self::PRODUCTS));
        foreach (self::PRODUCTS as $code => $spec) {
            $publishedAt = $publishedAt->copy()->addDay();
            if (! Product::withTrashed()->where('code', $code)->exists()) {
                $this->product($code, $spec, $categories, $charts, $values->all(), $publishedAt);
                $created++;
            }
        }

        $replaced = $this->replacePlaceholderPhotos();
        $banners = $this->banners();
        $password = $this->buyer();
        $sales = $this->demoSales();

        $this->command->info("Data contoh siap: {$created} produk baru, ".count(self::PRODUCTS).' produk contoh total.');
        if ($replaced > 0) {
            $this->command->info("Foto polos lama diganti foto asli: {$replaced} produk.");
        }
        if ($banners > 0) {
            $this->command->info("Banner beranda dipasang: {$banners}.");
        }
        if ($sales > 0) {
            $this->command->info("Pesanan selesai contoh untuk rak Terlaris: {$sales}.");
        }
        $this->command->info('Akun pembeli contoh: '.self::BUYER_EMAIL." / {$password}");
        $this->command->warn('Password dibuat ulang setiap seeder dijalankan. Hanya untuk lokal.');
    }

    /** @return array<string, int> slug => id */
    private function categories(): array
    {
        $editor = app(CategoryEditor::class);
        $ids = [];
        $order = 0;

        foreach (self::CATEGORIES as $slug => [$name, $gender, $parent, $requiresChart]) {
            $existing = Category::query()->where('slug', $slug)->first();
            $parentId = $parent === null ? null : ($ids[$parent] ?? throw new RuntimeException("Kategori induk {$parent} harus ditulis sebelum {$slug}."));
            $ids[$slug] = $existing !== null ? $existing->id : $editor->create(new CategoryData(
                name: $name,
                slug: $slug,
                parentId: $parentId,
                gender: $gender,
                sortOrder: $order,
                isActive: true,
                requiresSizeChart: $requiresChart,
            ))->id;
            $order++;
        }

        return $ids;
    }

    /** @return array<string, int> nama => id */
    private function sizeCharts(): array
    {
        $editor = app(SizeChartEditor::class);
        $ids = [];

        foreach (self::SIZE_CHARTS as $name => [$columns, $rows]) {
            $ids[$name] = SizeChart::query()->where('name', $name)->value('id')
                ?? $editor->create($name, SizeChartTable::from($columns, $rows))->id;
        }

        return $ids;
    }

    /**
     * @param  array{0: string, 1: string, 2: string|null, 3: list<string>, 4: list<string>, 5: int, 6: int, 7: int|null, 8: bool}  $spec
     * @param  array<string, int>  $categories
     * @param  array<string, int>  $charts
     * @param  array<string, AttributeValue>  $values  "size:M" / "color:HTM" => nilai atribut
     */
    private function product(string $code, array $spec, array $categories, array $charts, array $values, \DateTimeInterface $publishedAt): void
    {
        [$name, $category, $chart, $colors, $sizes, $price, $weight, $compareAt, $soldOut] = $spec;

        $product = app(ProductEditor::class)->create(new ProductData(
            name: $name,
            code: $code,
            slug: Str::slug($name),
            categoryId: $categories[$category],
            sizeChartId: $chart === null ? null : $charts[$chart],
        ));

        $valueIds = [
            ...array_map(fn (string $color) => $values["color:{$color}"]->id, $colors),
            ...array_map(fn (string $size) => $values["size:{$size}"]->id, $sizes),
        ];
        $variantIds = app(VariantGenerator::class)->generate($product->id, $valueIds, Money::of($price), $weight);

        $variants = ProductVariant::query()->whereIn('id', $variantIds)->orderBy('id')->get();
        foreach ($variants as $index => $variant) {
            if ($compareAt !== null) {
                $variant->update(['compare_at_price' => $compareAt]);
            }

            $qty = $soldOut ? 0 : self::STOCK_CYCLE[$index % count(self::STOCK_CYCLE)];
            if ($qty > 0) {
                app(ReceivesStock::class)->receive($variant->id, $qty, 'Stok awal data contoh');
            }
        }

        // Foto stok tidak menampilkan setiap warna, jadi dipasang untuk produk, tidak diikat ke varian warna.
        $this->uploadPhoto($product->id, $code, $name);

        app(ProductActivator::class)->activate($product->id);
        Product::query()->whereKey($product->id)->update(['published_at' => $publishedAt]);
    }

    /** Foto dari database/seeders/demo-photos/{kode}.jpg, lewat uploader yang sama dengan panel admin. */
    private function uploadPhoto(int $productId, string $code, string $name): void
    {
        $this->withCopyOf(
            __DIR__."/demo-photos/{$code}.jpg",
            fn (UploadedFile $file) => app(ProductImageUploader::class)->upload($productId, $file, null, $name),
        );
    }

    /**
     * Riwayat belanja pembeli contoh. Hanya untuk lokal: pesanan sungguhan menjadi dibayar lewat
     * callback Xendit, di sini status akhirnya ditulis langsung beserta riwayat lengkapnya. Stok tidak
     * dikurangi; anggap saja terjual sebelum stok contoh diterima.
     */
    private function demoSales(): int
    {
        if (Order::query()->where('notes', self::DEMO_ORDER_NOTE)->exists()) {
            return 0;
        }

        $buyer = Customer::query()->where('email', self::BUYER_EMAIL)->firstOrFail();
        $address = CustomerAddress::query()->where('customer_id', $buyer->id)->where('is_default', true)->first();
        $location = $address === null ? null : ShippingLocation::query()->find($address->shipping_location_id);
        if ($address === null || $location === null) {
            return 0;
        }

        $shippingAddress = [
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'address_line' => $address->address_line,
            'district' => $location->district,
            'city' => $location->city,
            'province' => $location->province,
            'postal_code' => $address->postal_code,
            'shipping_location_id' => $location->id,
        ];

        // Snapshot baris (SKU, nama, label, berat) dari katalog, sama seperti saat checkout.
        $variants = $this->demoSaleVariants();
        $snapshots = app(VariantDirectory::class)->find(array_values(array_map(fn (ProductVariant $v) => $v->id, $variants)));

        DB::transaction(function () use ($buyer, $shippingAddress, $variants, $snapshots): void {
            foreach (self::DEMO_SALES as $daysAgo => $lines) {
                $placedAt = Carbon::now()->subDays($daysAgo)->setTime(10, 15);
                $items = [];
                foreach ($lines as $code => $qty) {
                    $variant = $variants[$code];
                    $snapshot = $snapshots[$variant->id];
                    $items[] = [
                        'variant_id' => $variant->id,
                        'product_name' => $snapshot->productName,
                        'variant_label' => $snapshot->label,
                        'sku' => $snapshot->sku,
                        'unit_price' => $variant->price,
                        'price_group' => 'retail',
                        'qty' => $qty,
                        'line_total' => $variant->price * $qty,
                        'weight_g' => $snapshot->weightG,
                    ];
                }
                $subtotal = array_sum(array_column($items, 'line_total'));

                $order = new Order([
                    'ulid' => strtolower((string) Str::ulid($placedAt)),
                    'order_number' => 'INV/'.$placedAt->copy()->setTimezone('Asia/Jakarta')->format('Ymd').'/'.strtoupper(Str::random(6)),
                    'customer_id' => $buyer->id,
                    'subtotal' => $subtotal,
                    'discount_total' => 0,
                    'shipping_cost' => self::DEMO_SHIPPING_COST,
                    'insurance_cost' => 0,
                    'grand_total' => $subtotal + self::DEMO_SHIPPING_COST,
                    'total_weight_g' => array_sum(array_map(fn (array $i) => $i['weight_g'] * $i['qty'], $items)),
                    'shipping_address' => $shippingAddress,
                    'notes' => self::DEMO_ORDER_NOTE,
                    'payment_expires_at' => $placedAt->copy()->addDay(),
                ]);
                $order->forceFill([
                    'status' => OrderStatus::Completed,
                    'paid_at' => $placedAt->copy()->addMinutes(12),
                    'delivered_at' => $placedAt->copy()->addDays(3),
                    'completed_at' => $placedAt->copy()->addDays(5),
                    'created_at' => $placedAt,
                    'updated_at' => $placedAt->copy()->addDays(5),
                ])->save();

                OrderItem::insert(array_map(fn (array $item) => ['order_id' => $order->id, ...$item], $items));

                // Riwayat seperti pesanan yang berjalan normal: dibayar lewat callback, dikirim admin, diterima, selesai otomatis.
                $steps = [
                    [null, OrderStatus::PendingPayment, 'customer', $buyer->id, 0],
                    [OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null, 12],
                    [OrderStatus::Paid, OrderStatus::Processing, 'admin', null, 60 * 3],
                    [OrderStatus::Processing, OrderStatus::Shipped, 'admin', null, 60 * 24],
                    [OrderStatus::Shipped, OrderStatus::Delivered, 'shipping', null, 60 * 24 * 3],
                    [OrderStatus::Delivered, OrderStatus::Completed, 'system', null, 60 * 24 * 5],
                ];
                OrderStatusHistory::insert(array_map(fn (array $step) => [
                    'order_id' => $order->id,
                    'from_status' => $step[0]?->value,
                    'to_status' => $step[1]->value,
                    'actor_type' => $step[2],
                    'actor_id' => $step[3],
                    'created_at' => $placedAt->copy()->addMinutes($step[4]),
                ], $steps));
            }
        });

        return count(self::DEMO_SALES);
    }

    /**
     * Satu varian aktif pertama per produk yang ada di DEMO_SALES.
     *
     * @return array<string, ProductVariant> kode produk => varian
     */
    private function demoSaleVariants(): array
    {
        $variants = [];
        foreach (self::DEMO_SALES as $lines) {
            foreach (array_keys($lines) as $code) {
                $productId = Product::query()->where('code', $code)->value('id');
                $variants[$code] ??= ProductVariant::query()->where('product_id', $productId)->where('status', 'active')->orderBy('id')->firstOrFail();
            }
        }

        return $variants;
    }

    /**
     * Tiga banner contoh, lewat service yang sama dengan panel admin. Dilewati bila sudah ada banner
     * apa pun, agar banner buatan admin tidak tertimpa atau bertambah saat seeder dijalankan ulang.
     */
    private function banners(): int
    {
        if (Banner::query()->exists()) {
            return 0;
        }

        $sortOrder = 0;
        foreach (self::BANNERS as $slug => $title) {
            $data = ['title' => $title, 'link_url' => "/c/{$slug}", 'starts_at' => null, 'ends_at' => null, 'sort_order' => ++$sortOrder, 'is_active' => true];
            $this->withCopyOf(
                __DIR__."/demo-banners/{$slug}.jpg",
                fn (UploadedFile $file) => app(BannerEditor::class)->create($data, $file),
            );
        }

        return count(self::BANNERS);
    }

    /**
     * Uploader memindahkan atau menghapus file yang diterimanya, jadi yang diserahkan salinan
     * sementara; file di repo tetap utuh.
     *
     * @param  callable(UploadedFile): mixed  $use
     */
    private function withCopyOf(string $source, callable $use): void
    {
        if (! is_file($source)) {
            throw new RuntimeException('Gambar contoh tidak ada: '.basename(dirname($source)).'/'.basename($source));
        }

        $path = tempnam(sys_get_temp_dir(), 'demo-gambar-');
        if ($path === false || ! copy($source, $path)) {
            throw new RuntimeException('Tidak bisa menyalin gambar contoh ke file sementara.');
        }

        try {
            $use(new UploadedFile($path, basename($source), 'image/jpeg', null, true));
        } finally {
            @unlink($path);
        }
    }

    /**
     * Database dari seeder versi lama masih memakai satu foto polos per warna ("<nama> warna <warna>").
     * Diganti foto asli hanya bila semua foto produk itu masih foto polos tersebut; foto yang sudah
     * diganti atau ditambah admin tidak disentuh. Foto asli dipasang dulu karena produk aktif wajib punya foto.
     */
    private function replacePlaceholderPhotos(): int
    {
        $replaced = 0;
        foreach (array_keys(self::PRODUCTS) as $code) {
            $product = Product::query()->where('code', $code)->first();
            if ($product === null) {
                continue;
            }

            $images = ProductImage::query()->where('product_id', $product->id)->get();
            $placeholders = $images->filter(
                fn (ProductImage $image) => $image->variant_id !== null && str_starts_with((string) $image->alt, "{$product->name} warna "),
            );
            if ($placeholders->isEmpty() || $placeholders->count() !== $images->count()) {
                continue;
            }

            $this->uploadPhoto($product->id, $code, $product->name);
            foreach ($placeholders as $image) {
                app(ProductImageManager::class)->delete($image);
            }
            $replaced++;
        }

        return $replaced;
    }

    /** Akun pembeli contoh yang sudah terverifikasi dan punya alamat utama; mengembalikan password barunya. */
    private function buyer(): string
    {
        $password = Str::password(16, symbols: false);

        $buyer = Customer::query()->firstOrNew(['email' => self::BUYER_EMAIL]);
        $buyer->fill(['name' => 'Pembeli Contoh', 'phone' => '081234567890', 'password' => $password]);
        $buyer->forceFill(['email_verified_at' => $buyer->email_verified_at ?? now()])->save();

        $location = ShippingLocation::query()->orderBy('id')->first();
        if ($location === null) {
            $this->command->warn('Belum ada data kecamatan: impor dulu (lihat README), lalu jalankan seeder ini lagi untuk membuat alamat pembeli.');
        } elseif (! CustomerAddress::query()->where('customer_id', $buyer->id)->exists()) {
            app(AddressBook::class)->add($buyer->id, [
                'label' => 'Rumah',
                'recipient_name' => 'Pembeli Contoh',
                'phone' => '081234567890',
                'address_line' => 'Jl. Contoh No. 1, RT 01/RW 02',
                'shipping_location_id' => $location->id,
                'postal_code' => $location->postal_code ?? '40132',
            ], makeDefault: true);
        }

        return $password;
    }
}
