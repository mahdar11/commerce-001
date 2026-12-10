<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Customer\Infrastructure\Models\CustomerGroup;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Inventory\Domain\Contracts\ReservesStock;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockReservation;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;

beforeEach(function () {
    Sleep::fake();
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'checkout.payment_ttl_minutes' => 60,
    ]);
});

afterEach(fn () => Carbon::setTestNow());

/** Pembeli terverifikasi dengan satu alamat di kecamatan berkode JNE CGK10101. */
function buyerWithAddress(?Customer $customer = null, ?string $district = null): array
{
    $customer ??= Customer::factory()->create();
    $location = ShippingLocation::factory()->create([
        'province' => 'DKI Jakarta', 'city' => 'Kota Jakarta Selatan', 'jne_destination_code' => 'CGK10101',
        ...($district === null ? [] : ['district' => $district]),
    ]);
    $address = CustomerAddress::factory()->for($customer)->in($location->id)->create([
        'recipient_name' => 'Siti Aminah', 'phone' => '081234567890', 'address_line' => 'Jl. Melawai No. 5', 'postal_code' => '12110',
    ]);

    return [$customer, $address];
}

function addToCart(Customer $customer, ProductVariant $variant, int $qty): void
{
    test()->actingAs($customer, 'web')
        ->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => $qty])
        ->assertSuccessful();
}

function checkout(Customer $customer, array $body, ?string $key = 'kunci-checkout-0001'): TestResponse
{
    $headers = $key === null ? [] : ['Idempotency-Key' => $key];

    return test()->actingAs($customer, 'web')->postJson('/api/v1/checkout', $body, $headers);
}

/** Satu produk dengan dua ukuran: retail Rp150.000, reseller Rp120.000 (≥1) dan Rp110.000 (≥12). */
function tieredSizes(): array
{
    $product = Product::factory()->create(['status' => 'active']);
    $groupId = CustomerGroup::where('code', 'reseller')->value('id');

    return collect(['S', 'M'])->map(function () use ($product, $groupId) {
        $variant = ProductVariant::factory()->for($product)->create(['price' => 150_000, 'weight_g' => 500, 'status' => 'active']);
        InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => 50, 'reserved' => 0]);
        foreach ([1 => 120_000, 12 => 110_000] as $minQty => $price) {
            DB::table('variant_group_prices')->insert([
                'variant_id' => $variant->id, 'customer_group_id' => $groupId, 'min_qty' => $minQty, 'price' => $price,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $variant;
    })->all();
}

describe('placing the order', function () {
    it('turns the cart into a pending order with reserved stock and a shipment snapshot (FSD §3)', function () {
        Carbon::setTestNow('2026-12-10 03:00:00');
        [$customer, $address] = buyerWithAddress(district: 'Kebayoran Baru');
        [$gamis, $mukena] = [sellableVariant(available: 5), sellableVariant(available: 5, price: 200_000)];
        addToCart($customer, $gamis, 2);
        addToCart($customer, $mukena, 1);

        $response = checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG', 'notes' => 'Bungkus rapi'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.subtotal', 500_000)
            ->assertJsonPath('data.shipping_cost', 24_000) // 1.500 g + 100 g packing → 2 kg × Rp12.000
            ->assertJsonPath('data.grand_total', 524_000)
            ->assertJsonPath('data.payment_expires_at', '2026-12-10T04:00:00+00:00')
            ->assertJsonPath('data.payment_url', null);

        $order = Order::where('ulid', $response->json('data.ulid'))->sole();
        expect($order)
            ->customer_id->toBe($customer->id)
            ->order_number->toBe($response->json('data.number'))
            ->total_weight_g->toBe(1500)
            ->notes->toBe('Bungkus rapi')
            ->shipping_address->toMatchArray([
                'recipient_name' => 'Siti Aminah',
                'phone' => '081234567890',
                'address_line' => 'Jl. Melawai No. 5',
                'district' => 'Kebayoran Baru',
                'city' => 'Kota Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'postal_code' => '12110',
            ])
            ->and(OrderItem::where('order_id', $order->id)->orderBy('variant_id')->get(['variant_id', 'unit_price', 'qty', 'price_group'])->toArray())->toBe([
                ['variant_id' => $gamis->id, 'unit_price' => 150_000, 'qty' => 2, 'price_group' => 'retail'],
                ['variant_id' => $mukena->id, 'unit_price' => 200_000, 'qty' => 1, 'price_group' => 'retail'],
            ]);

        expect(InventoryStock::find($gamis->id)->reserved)->toBe(2)
            ->and(InventoryStock::find($mukena->id)->reserved)->toBe(1)
            ->and(StockReservation::where('order_id', $order->id)->pluck('expires_at')->map->toIso8601String()->unique()->all())->toBe(['2026-12-10T04:00:00+00:00']);

        expect((array) DB::table('shipments')->where('order_id', $order->id)->first(['courier', 'service_code', 'service_name', 'origin_code', 'destination_code', 'weight_g', 'cost', 'etd_from', 'etd_to', 'status']))->toBe([
            'courier' => 'jne', 'service_code' => 'REG', 'service_name' => 'JNE Reguler', 'origin_code' => 'FLAT', 'destination_code' => 'CGK10101',
            'weight_g' => 1600, 'cost' => 24_000, 'etd_from' => 2, 'etd_to' => 3, 'status' => 'pending',
        ]);

        // Barang yang dipesan keluar dari keranjang.
        $this->actingAs($customer, 'web')->getJson('/api/v1/cart')->assertJsonPath('items', []);
    });

    it('ignores prices, costs and totals sent by the client (AC-03)', function () {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(price: 150_000), 1);

        checkout($customer, [
            'address_id' => $address->id, 'shipping_service' => 'REG',
            'unit_price' => 1, 'subtotal' => 1, 'shipping_cost' => 0, 'grand_total' => 1, 'discount_total' => 150_000,
        ])->assertCreated()
            ->assertJsonPath('data.subtotal', 150_000)
            ->assertJsonPath('data.shipping_cost', 12_000)
            ->assertJsonPath('data.grand_total', 162_000);
    });

    it('charges a reseller the tier for the combined quantity and records the price group (AC-13)', function () {
        [$s, $m] = tieredSizes();
        [$customer, $address] = buyerWithAddress(Customer::factory()->reseller()->create());
        addToCart($customer, $s, 5);
        addToCart($customer, $m, 7);

        $ulid = checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertCreated()->json('data.ulid');

        expect(OrderItem::whereHas('order', fn ($q) => $q->where('ulid', $ulid))->get()->map->only(['unit_price', 'price_group'])->unique()->values()->all())
            ->toBe([['unit_price' => 110_000, 'price_group' => 'reseller']]);
    });

    it('charges retail while the reseller application is still pending (AC-14)', function () {
        [$s, $m] = tieredSizes();
        [$customer, $address] = buyerWithAddress();
        ResellerApplication::factory()->for($customer)->create();
        addToCart($customer, $s, 6);
        addToCart($customer, $m, 6);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 1_800_000);

        expect(OrderItem::pluck('price_group')->unique()->all())->toBe(['retail']);
    });

    it('leaves lines that cannot be bought in the cart', function () {
        [$customer, $address] = buyerWithAddress();
        [$ok, $soldOut] = [sellableVariant(), sellableVariant()];
        addToCart($customer, $ok, 1);
        addToCart($customer, $soldOut, 1);
        InventoryStock::whereKey($soldOut->id)->update(['on_hand' => 0]);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 150_000);

        $this->actingAs($customer, 'web')->getJson('/api/v1/cart')
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.variant_id', $soldOut->id);
    });

    it('asks the buyer to review the cart when the total changed since it was shown', function () {
        [$customer, $address] = buyerWithAddress();
        $variant = sellableVariant(price: 150_000);
        addToCart($customer, $variant, 1);
        $variant->update(['price' => 175_000]);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG', 'expected_total' => 162_000])
            ->assertConflict()
            ->assertJsonPath('code', 'TOTAL_CHANGED')
            ->assertJsonPath('message', 'Total belanja berubah menjadi Rp187.000. Periksa lagi sebelum membayar.');

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG', 'expected_total' => 187_000], 'kunci-checkout-0002')
            ->assertCreated();
    });
});

describe('stock (AC-01)', function () {
    it('sells the last piece once: the second buyer gets INSUFFICIENT_STOCK', function () {
        $variant = sellableVariant(available: 1);
        [$first, $firstAddress] = buyerWithAddress();
        [$second, $secondAddress] = buyerWithAddress();
        addToCart($first, $variant, 1);
        addToCart($second, $variant, 1);

        checkout($first, ['address_id' => $firstAddress->id, 'shipping_service' => 'REG'])->assertCreated();
        checkout($second, ['address_id' => $secondAddress->id, 'shipping_service' => 'REG'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'INSUFFICIENT_STOCK');

        expect(Order::count())->toBe(1)
            ->and(InventoryStock::find($variant->id)->reserved)->toBe(1);
    });

    it('rolls the whole order back when the stock is taken between reading the cart and reserving', function () {
        [$customer, $address] = buyerWithAddress();
        $variant = sellableVariant(available: 2);
        addToCart($customer, $variant, 2);

        // Pembeli lain mengambil stok tepat sebelum reservasi dikunci.
        $this->app->extend(ReservesStock::class, function (ReservesStock $inner) use ($variant) {
            return new class($inner, $variant->id) implements ReservesStock
            {
                public function __construct(private ReservesStock $inner, private int $variantId) {}

                public function reserve(int $orderId, array $lines, Carbon $expiresAt): void
                {
                    InventoryStock::whereKey($this->variantId)->update(['reserved' => 1]);
                    $this->inner->reserve($orderId, $lines, $expiresAt);
                }
            };
        });

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'INSUFFICIENT_STOCK')
            ->assertJsonPath('errors.cart.0', 'Stok '.$variant->product->name.' tidak cukup lagi. Periksa keranjang.');

        expect(Order::count())->toBe(0)
            ->and(DB::table('shipments')->count())->toBe(0)
            ->and(DB::table('idempotency_keys')->count())->toBe(0);
        $this->actingAs($customer, 'web')->getJson('/api/v1/cart')->assertJsonCount(1, 'items');
    });
});

describe('Idempotency-Key (FSD §1)', function () {
    it('replays the first answer for a repeated request instead of ordering twice', function () {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);
        $body = ['address_id' => $address->id, 'shipping_service' => 'REG'];

        $first = checkout($customer, $body)->assertCreated();
        $again = checkout($customer, $body)->assertCreated()->assertHeader('Idempotent-Replayed', 'true');

        // jsonb tidak menjaga urutan kunci; isinya yang harus sama.
        expect($again->json())->toEqual($first->json())
            ->and(Order::count())->toBe(1);
    });

    it('refuses the same key with a different body (409)', function () {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);
        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertCreated();

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'YES'])
            ->assertConflict()
            ->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
    });

    it('answers 409 while the first request with the key is still running', function () {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);
        $body = ['address_id' => $address->id, 'shipping_service' => 'REG'];
        DB::table('idempotency_keys')->insert([
            'scope' => 'checkout', 'customer_id' => $customer->id, 'key' => 'kunci-checkout-0001',
            'request_hash' => hash('sha256', json_encode(['address_id' => $address->id, 'expected_total' => null, 'notes' => null, 'shipping_service' => 'REG'])),
            'expires_at' => now()->addDay(), 'created_at' => now(),
        ]);

        checkout($customer, $body)->assertConflict()->assertJsonPath('code', 'IDEMPOTENCY_IN_PROGRESS');
        expect(Order::count())->toBe(0);
    });

    it('keeps keys per customer', function () {
        $variant = sellableVariant();
        [$a, $aAddress] = buyerWithAddress();
        [$b, $bAddress] = buyerWithAddress();
        addToCart($a, $variant, 1);
        addToCart($b, $variant, 1);

        checkout($a, ['address_id' => $aAddress->id, 'shipping_service' => 'REG'], 'kunci-sama-123')->assertCreated();
        checkout($b, ['address_id' => $bAddress->id, 'shipping_service' => 'REG'], 'kunci-sama-123')->assertCreated();

        expect(Order::count())->toBe(2);
    });

    it('frees the key after a refused request so the buyer can retry', function () {
        [$customer, $address] = buyerWithAddress();

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertUnprocessable();
        addToCart($customer, sellableVariant(), 1);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertCreated();
    });

    it('requires a well-formed key', function (?string $key) {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'], $key)
            ->assertBadRequest()
            ->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');
        expect(Order::count())->toBe(0);
    })->with(['missing' => [null], 'too short' => ['abc'], 'odd characters' => ['kunci checkout!!']]);

    it('prunes keys older than a day', function () {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);
        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertCreated();

        $this->travel(25)->hours();
        $this->artisan('checkout:prune-idempotency-keys')->assertSuccessful();

        expect(DB::table('idempotency_keys')->count())->toBe(0);
    });
});

describe('refusals', function () {
    it('refuses an empty cart', function () {
        [$customer, $address] = buyerWithAddress();

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart' => 'Keranjang masih kosong.']);
    });

    it('validates the address and the service', function (Closure $body, string $field) {
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);

        checkout($customer, $body($address))->assertUnprocessable()->assertJsonValidationErrors($field);

        expect(Order::count())->toBe(0)
            ->and(InventoryStock::sum('reserved'))->toBe(0);
    })->with([
        'someone else\'s address' => [fn ($a) => ['address_id' => buyerWithAddress()[1]->id, 'shipping_service' => 'REG'], 'address_id'],
        'no address' => [fn ($a) => ['shipping_service' => 'REG'], 'address_id'],
        'no service' => [fn ($a) => ['address_id' => $a->id], 'shipping_service'],
        'service outside the whitelist' => [fn ($a) => ['address_id' => $a->id, 'shipping_service' => 'JTR'], 'shipping_service'],
        'notes too long' => [fn ($a) => ['address_id' => $a->id, 'shipping_service' => 'REG', 'notes' => str_repeat('a', 501)], 'notes'],
    ]);

    it('refuses a service JNE does not offer to the address', function () {
        config(['shipping.flat' => ['REG' => ['per_kg' => 12_000, 'etd_from' => 2, 'etd_to' => 3]]]);
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'YES'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipping_service' => 'Layanan JNE ini tidak tersedia untuk alamat tersebut.']);
    });

    it('blocks checkout when the shipping cost cannot be computed (FSD §6)', function () {
        config([
            'shipping.driver' => 'jne',
            'services.jne' => ['base_url' => 'https://jne.test', 'username' => 'u', 'api_key' => 'k', 'origin_code' => 'BDO10000', 'timeout' => 5],
        ]);
        Http::fake(['https://jne.test/*' => Http::response('Bad Gateway', 502)]);
        [$customer, $address] = buyerWithAddress();
        addToCart($customer, sellableVariant(), 1);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Ongkir belum bisa dihitung, coba lagi.');

        expect(Order::count())->toBe(0)
            ->and(DB::table('idempotency_keys')->count())->toBe(0);
    });

    it('needs a verified email', function () {
        [$customer, $address] = buyerWithAddress(Customer::factory()->unverified()->create());
        addToCart($customer, sellableVariant(), 1);

        checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG'])->assertForbidden();
        expect(Order::count())->toBe(0);
    });

    it('is for logged-in customers only', function () {
        $this->postJson('/api/v1/checkout', [], ['Idempotency-Key' => 'kunci-checkout-0001'])->assertUnauthorized();
    });

    it('limits checkout to 10 a minute per customer (FSD §10)', function () {
        [$customer] = buyerWithAddress();

        foreach (range(1, 10) as $_) {
            checkout($customer, [], null)->assertBadRequest();
        }

        checkout($customer, [], null)->assertTooManyRequests();
    });
});
