<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Order\Infrastructure\Services\OrderStateMachine;
use Modules\Shipping\Domain\Contracts\Exceptions\LabelUnavailable;
use Modules\Shipping\Domain\Contracts\Shipments;
use Modules\Shipping\Domain\Contracts\ShippingLabels;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Modules\Shipping\Infrastructure\Services\PdfShippingLabels;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'shipping.labels.disk' => 'labels',
        'shipping.goods_description' => 'Pakaian dan aksesori fashion',
        'shipping.shipper' => ['name' => 'Toko Fashion', 'phone' => '0221234567', 'address' => 'Jl. Braga No. 10', 'city' => 'Bandung', 'zip' => '40111'],
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Storage::fake('labels');
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

/** Order dibayar dan sedang diproses gudang; $awb null berarti resi belum terbit. */
function orderAwaitingPacking(?string $awb = '0114541800009306', string $email = 'siti@example.test'): Order
{
    [, $order] = checkoutOneGamis(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => $email]));
    $machine = app(OrderStateMachine::class);
    $machine->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);
    if ($awb !== null) {
        app(Shipments::class)->assignAwb($order->id, $awb);
    }
    $machine->transition($order->id, OrderStatus::Paid, OrderStatus::Processing, 'admin', 1);

    return $order->refresh();
}

function labelStaff(AdminRole $role = AdminRole::WarehouseStaff): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** Jumlah halaman PDF dari dompdf (objek /Type /Page, bukan /Pages). */
function pdfPageCount(string $pdf): int
{
    return preg_match_all('#/Type\s*/Page[^s]#', $pdf);
}

describe('label content (FSD §6: A6, barcode Code128 AWB, pengirim, penerima, layanan, berat, isi)', function () {
    it('prints the AWB as a barcode and in text, with shipper, recipient, service, weight and contents', function () {
        $order = orderAwaitingPacking();
        $html = app(PdfShippingLabels::class)->html([$order->id]);

        expect($html)
            ->toContain('data-barcode="0114541800009306"')
            ->toContain('0114541800009306')
            ->toContain($order->order_number)
            ->toContain('JNE Reguler')
            ->toContain('Siti Aminah')
            ->toContain('Toko Fashion')
            ->toContain('Jl. Braga No. 10')
            ->toContain('0221234567')
            ->toContain('Pakaian dan aksesori fashion')
            ->toContain('1 pcs')
            ->toContain(str_replace('.', ',', number_format(Shipment::where('order_id', $order->id)->sole()->weight_g / 1000, 1)).' kg')
            ->toContain('NON-COD')
            ->and(substr_count($html, 'class="bar"'))->toBeGreaterThan(20);
    });

    it('keeps product names off the label, so the parcel does not reveal what is inside', function () {
        $order = orderAwaitingPacking();

        expect(app(PdfShippingLabels::class)->html([$order->id]))
            ->not->toContain(OrderItem::where('order_id', $order->id)->sole()->product_name);
    });

    it('escapes what the buyer typed', function () {
        $order = orderAwaitingPacking();
        $order->forceFill(['shipping_address' => [...$order->shipping_address, 'recipient_name' => '<script>alert(1)</script>']])->save();

        expect(app(PdfShippingLabels::class)->html([$order->id]))
            ->not->toContain('<script>alert(1)</script>')
            ->toContain('&lt;script&gt;');
    });
});

describe('printing one label', function () {
    it('returns an A6 PDF and keeps it in storage for reprints', function () {
        $order = orderAwaitingPacking();

        $response = $this->actingAs(labelStaff(), 'admin')->get("/admin/orders/{$order->ulid}/label")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="label-0114541800009306.pdf"');

        $pdf = (string) $response->getContent();
        $path = Shipment::where('order_id', $order->id)->sole()->label_path;
        expect($pdf)->toStartWith('%PDF-')
            ->and($pdf)->toContain('/MediaBox [0.000 0.000 297.638 419.528]')
            ->and(pdfPageCount($pdf))->toBe(1)
            ->and($path)->toBe('labels/0114541800009306.pdf');
        Storage::disk('labels')->assertExists($path);
    });

    it('serves the stored file on reprint instead of drawing a new one', function () {
        $order = orderAwaitingPacking();
        $staff = labelStaff();
        $this->actingAs($staff, 'admin')->get("/admin/orders/{$order->ulid}/label")->assertOk();
        Storage::disk('labels')->put('labels/0114541800009306.pdf', '%PDF-stored');

        expect($this->actingAs($staff, 'admin')->get("/admin/orders/{$order->ulid}/label")->getContent())->toBe('%PDF-stored');
    });

    it('draws the label again when the stored file is gone', function () {
        $order = orderAwaitingPacking();
        $staff = labelStaff();
        $this->actingAs($staff, 'admin')->get("/admin/orders/{$order->ulid}/label")->assertOk();
        Storage::disk('labels')->delete('labels/0114541800009306.pdf');

        expect($this->actingAs($staff, 'admin')->get("/admin/orders/{$order->ulid}/label")->getContent())->toStartWith('%PDF-');
        Storage::disk('labels')->assertExists('labels/0114541800009306.pdf');
    });

    it('can be reprinted after the parcel was handed to JNE', function () {
        $order = orderAwaitingPacking();
        $staff = labelStaff();
        $this->actingAs($staff, 'admin')->post("/admin/orders/{$order->ulid}/ship")->assertSessionHasNoErrors();

        $this->actingAs($staff, 'admin')->get("/admin/orders/{$order->ulid}/label")->assertOk();
    });

    it('refuses without an AWB, back on the order page with the reason', function () {
        $order = orderAwaitingPacking(awb: null);

        $this->actingAs(labelStaff(), 'admin')
            ->from("/admin/orders/{$order->ulid}")
            ->get("/admin/orders/{$order->ulid}/label")
            ->assertRedirect("/admin/orders/{$order->ulid}")
            ->assertSessionHasErrors(['order' => "Label belum bisa dicetak untuk {$order->order_number}: resi belum terbit atau pesanan tidak sedang dikirim."]);
        expect(Storage::disk('labels')->allFiles())->toBe([]);
    });

    it('refuses for an order that was cancelled', function () {
        $order = orderAwaitingPacking();
        $order->forceFill(['status' => OrderStatus::Cancelled])->save();

        expect(fn () => app(ShippingLabels::class)->pdf([$order->id]))->toThrow(LabelUnavailable::class);
    });

    it('lets super admins, order admins and warehouse staff print, and nobody else', function (AdminRole $role, int $status) {
        $order = orderAwaitingPacking();

        $this->actingAs(labelStaff($role), 'admin')->get("/admin/orders/{$order->ulid}/label")->assertStatus($status);
    })->with([
        'warehouse staff' => [AdminRole::WarehouseStaff, 200],
        'order admin' => [AdminRole::OrderAdmin, 200],
        'super admin' => [AdminRole::SuperAdmin, 200],
        'catalog admin' => [AdminRole::CatalogAdmin, 403],
    ]);

    it('sends guests to the admin login and answers 404 for an unknown order', function () {
        $order = orderAwaitingPacking();

        $this->get("/admin/orders/{$order->ulid}/label")->assertRedirect('/admin/login');
        $this->actingAs(labelStaff(), 'admin')->get('/admin/orders/01JFZZZZZZZZZZZZZZZZZZZZZZ/label')->assertNotFound();
    });
});

describe('printing labels in bulk (POST /admin/orders/labels)', function () {
    it('puts one A6 page per order in a single PDF', function () {
        $first = orderAwaitingPacking('0114541800009306', 'a@example.test');
        $second = orderAwaitingPacking('0114541800009307', 'b@example.test');

        $response = $this->actingAs(labelStaff(), 'admin')
            ->post('/admin/orders/labels', ['orders' => [$first->ulid, $second->ulid]])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        expect(pdfPageCount((string) $response->getContent()))->toBe(2)
            ->and($response->headers->get('Content-Disposition'))->toStartWith('inline; filename="label-');
    });

    it('keeps each label on one page even with the longest address a buyer can save', function () {
        $orders = [orderAwaitingPacking('0114541800009306', 'a@example.test'), orderAwaitingPacking('0114541800009307', 'b@example.test')];
        foreach ($orders as $order) {
            $order->forceFill(['shipping_address' => [
                ...$order->shipping_address,
                'recipient_name' => str_repeat('Nama Penerima Panjang ', 5),
                'address_line' => str_repeat('Jl. Kebon Jeruk Raya Gang Mawar ', 8),
            ]])->save();
        }

        $pdf = app(ShippingLabels::class)->pdf([$orders[0]->id, $orders[1]->id]);

        expect(pdfPageCount($pdf->content))->toBe(2);
    });

    it('keeps the order the admin picked', function () {
        $first = orderAwaitingPacking('0114541800009306', 'a@example.test');
        $second = orderAwaitingPacking('0114541800009307', 'b@example.test');

        $html = app(PdfShippingLabels::class)->html([$second->id, $first->id]);

        expect(strpos($html, '0114541800009307'))->toBeLessThan(strpos($html, '0114541800009306'));
    });

    it('names every order that cannot be printed and prints nothing', function () {
        $ready = orderAwaitingPacking('0114541800009306', 'a@example.test');
        $noAwb = orderAwaitingPacking(null, 'b@example.test');

        $this->actingAs(labelStaff(), 'admin')
            ->postJson('/admin/orders/labels', ['orders' => [$ready->ulid, $noAwb->ulid]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['orders' => "Label belum bisa dicetak untuk {$noAwb->order_number}: resi belum terbit atau pesanan tidak sedang dikirim."]);
    });

    it('validates the selection', function (mixed $orders, string $field) {
        $this->actingAs(labelStaff(), 'admin')
            ->postJson('/admin/orders/labels', ['orders' => $orders])
            ->assertStatus(422)
            ->assertJsonValidationErrors($field);
    })->with([
        'nothing picked' => [[], 'orders'],
        'not a list' => ['01JF', 'orders'],
        'unknown order' => [['01JFZZZZZZZZZZZZZZZZZZZZZZ'], 'orders.0'],
        'more than 50' => [array_fill(0, 51, '01JFZZZZZZZZZZZZZZZZZZZZZZ'), 'orders'],
    ]);

    it('is closed to roles without the label permission', function () {
        $order = orderAwaitingPacking();

        $this->actingAs(labelStaff(AdminRole::CatalogAdmin), 'admin')
            ->postJson('/admin/orders/labels', ['orders' => [$order->ulid]])
            ->assertForbidden();
    });
});

describe('print buttons on the admin order pages', function () {
    it('marks which rows can be printed and offers bulk printing only to roles that may print', function () {
        $ready = orderAwaitingPacking('0114541800009306', 'a@example.test');
        orderAwaitingPacking(null, 'b@example.test');

        $this->actingAs(labelStaff(), 'admin')->get('/admin/orders?status=processing')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('can_print_labels', true)
                ->where('orders.data', fn ($rows) => collect($rows)->where('label_ready', true)->pluck('ulid')->all() === [$ready->ulid]));

        // Belum ada role yang hanya bisa melihat order; izin langsung menjaga tombol tetap mengikuti izin.
        $viewer = AdminUser::factory()->withTwoFactorConfirmed()->create();
        $viewer->givePermissionTo(['admin.access', 'orders.view']);
        $this->actingAs($viewer, 'admin')->get('/admin/orders')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('can_print_labels', false));
    });

    it('shows the label button on the order page once the AWB exists', function () {
        $ready = orderAwaitingPacking('0114541800009306', 'a@example.test');
        $noAwb = orderAwaitingPacking(null, 'b@example.test');
        $staff = labelStaff();

        $this->actingAs($staff, 'admin')->get("/admin/orders/{$ready->ulid}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('actions.label', true));
        $this->actingAs($staff, 'admin')->get("/admin/orders/{$noAwb->ulid}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('actions.label', false));
    });
});
