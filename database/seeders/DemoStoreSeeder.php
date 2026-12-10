<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Modules\Catalog\Application\Data\CategoryData;
use Modules\Catalog\Application\Data\ProductData;
use Modules\Catalog\Database\Seeders\CatalogAttributeSeeder;
use Modules\Catalog\Domain\ValueObjects\SizeChartTable;
use Modules\Catalog\Infrastructure\Models\AttributeValue;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Catalog\Infrastructure\Models\SizeChart;
use Modules\Catalog\Infrastructure\Services\CategoryEditor;
use Modules\Catalog\Infrastructure\Services\ProductActivator;
use Modules\Catalog\Infrastructure\Services\ProductEditor;
use Modules\Catalog\Infrastructure\Services\ProductImageUploader;
use Modules\Catalog\Infrastructure\Services\SizeChartEditor;
use Modules\Catalog\Infrastructure\Services\VariantGenerator;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Customer\Infrastructure\Services\AddressBook;
use Modules\Inventory\Domain\Contracts\ReceivesStock;
use Modules\SharedKernel\Domain\ValueObjects\Money;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;
use RuntimeException;

/**
 * Data contoh untuk mencoba toko di lokal: kategori, 12 produk aktif dengan varian, stok, dan
 * foto polos, serta satu akun pembeli terverifikasi dengan alamat.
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

        $password = $this->buyer();

        $this->command->info("Data contoh siap: {$created} produk baru, ".count(self::PRODUCTS).' produk contoh total.');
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

        $variants = ProductVariant::query()->whereIn('id', $variantIds)->with('attributeValues.attribute')->orderBy('id')->get();
        $firstOfColor = [];
        foreach ($variants as $index => $variant) {
            if ($compareAt !== null) {
                $variant->update(['compare_at_price' => $compareAt]);
            }

            $qty = $soldOut ? 0 : self::STOCK_CYCLE[$index % count(self::STOCK_CYCLE)];
            if ($qty > 0) {
                app(ReceivesStock::class)->receive($variant->id, $qty, 'Stok awal data contoh');
            }

            $color = $variant->attributeValues->first(fn (AttributeValue $v) => $v->attribute->code === 'color');
            if ($color !== null) {
                $firstOfColor[$color->value] ??= [$variant->id, $color];
            }
        }

        // Satu foto polos per warna, terikat ke varian warna itu agar galeri berganti saat warna dipilih.
        foreach ($colors as $colorCode) {
            [$variantId, $color] = $firstOfColor[$colorCode];
            $this->uploadPlaceholder($product->id, $variantId, $name, $color);
        }

        app(ProductActivator::class)->activate($product->id);
        Product::query()->whereKey($product->id)->update(['published_at' => $publishedAt]);
    }

    private function uploadPlaceholder(int $productId, int $variantId, string $name, AttributeValue $color): void
    {
        $path = tempnam(sys_get_temp_dir(), 'demo-foto-');
        if ($path === false) {
            throw new RuntimeException('Tidak bisa membuat file sementara untuk foto contoh.');
        }

        try {
            file_put_contents($path, $this->placeholderJpeg($name, $color->label, $color->hex_color ?? '#D4D4D4'));
            app(ProductImageUploader::class)->upload(
                $productId,
                new UploadedFile($path, 'contoh.jpg', 'image/jpeg', null, true),
                $variantId,
                "{$name} warna {$color->label}",
            );
        } finally {
            @unlink($path);
        }
    }

    /** Gambar polos 600×750 berwarna sesuai varian, dengan nama produk; bukan foto sungguhan. */
    private function placeholderJpeg(string $name, string $colorLabel, string $hex): string
    {
        $image = imagecreatetruecolor(600, 750);
        if ($image === false) {
            throw new RuntimeException('GD tidak bisa membuat gambar contoh.');
        }

        [$r, $g, $b] = array_map(fn (string $pair) => min(255, max(0, (int) hexdec($pair))), str_split(ltrim($hex, '#'), 2));
        $light = (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150;
        $background = (int) imagecolorallocate($image, $r, $g, $b);
        $ink = $light ? (int) imagecolorallocate($image, 38, 38, 38) : (int) imagecolorallocate($image, 250, 250, 250);
        $panel = $light ? (int) imagecolorallocatealpha($image, 0, 0, 0, 115) : (int) imagecolorallocatealpha($image, 255, 255, 255, 110);

        imagefill($image, 0, 0, $background);
        imagefilledrectangle($image, 60, 80, 540, 580, $panel);
        imagefilledrectangle($image, 0, 640, 600, 750, $panel);
        imagestring($image, 5, 24, 668, $name, $ink);
        imagestring($image, 4, 24, 698, "Warna {$colorLabel} - foto contoh", $ink);

        ob_start();
        imagejpeg($image, null, 85);

        return (string) ob_get_clean();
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
