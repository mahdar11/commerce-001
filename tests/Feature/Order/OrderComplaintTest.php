<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\ComplaintReceived;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'order.auto_complete_days' => 3,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

function buyerOf(Order $order): Customer
{
    return Customer::findOrFail($order->customer_id);
}

/** @param array<string, mixed> $payload */
function fileComplaint(Order $order, array $payload = [], ?Customer $as = null): TestResponse
{
    return test()->actingAs($as ?? buyerOf($order), 'web')->postJson("/api/v1/orders/{$order->ulid}/complaint", [
        'category' => 'wrong_size',
        'description' => 'Ukuran yang datang L, padahal saya pesan M.',
        ...$payload,
    ]);
}

function complaintAdmin(AdminRole $role = AdminRole::OrderAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('buyer files a complaint from the account', function () {
    it('records the complaint and tells the order team', function () {
        $order = deliveredOrder();
        $team = complaintAdmin();
        $catalog = complaintAdmin(AdminRole::CatalogAdmin);
        Carbon::setTestNow('2026-12-11 05:00:00');

        fileComplaint($order, ['description' => '  Ukuran yang datang L, padahal saya pesan M.  '])
            ->assertCreated()
            ->assertJsonPath('data.complaint', [
                'category' => 'wrong_size',
                'category_label' => 'Ukuran tidak sesuai pesanan',
                'description' => 'Ukuran yang datang L, padahal saya pesan M.',
                'created_at' => '2026-12-11T05:00:00+00:00',
                'resolved_at' => null,
                'resolution_note' => null,
            ])
            ->assertJsonPath('data.can_complain_until', null);

        expect(OrderComplaint::where('order_id', $order->id)->sole()->customer_id)->toBe($order->customer_id)
            ->and($order->refresh()->status)->toBe(OrderStatus::Delivered);
        Notification::assertSentTo($team, ComplaintReceived::class, function (ComplaintReceived $notification) use ($team, $order) {
            $mail = $notification->toMail($team);

            return $mail->subject === "Komplain baru: {$order->order_number}"
                && str_contains(implode(' ', $mail->introLines), 'Ukuran tidak sesuai pesanan')
                && $mail->actionUrl === url("/admin/orders/{$order->ulid}");
        });
        Notification::assertNotSentTo($catalog, ComplaintReceived::class);
    });

    it('shows the buyer until when a complaint can be filed', function () {
        $order = deliveredOrder();

        $this->actingAs(buyerOf($order), 'web')->get("/account/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.can_complain_until', '2026-12-13T03:00:00+00:00')
                ->where('order.complaint', null)
                ->where('complaint_categories', fn ($categories) => collect($categories)->pluck('value')->all()
                    === ['not_received', 'wrong_size', 'wrong_item', 'damaged', 'missing_item', 'other']));
    });

    it('validates the category and asks for a real description', function (array $payload, string $field) {
        $order = deliveredOrder();

        fileComplaint($order, $payload)->assertStatus(422)->assertJsonValidationErrors($field);
        expect(OrderComplaint::count())->toBe(0);
    })->with([
        'unknown category' => [['category' => 'refund_now'], 'category'],
        'no description' => [['description' => '   '], 'description'],
        'too short' => [['description' => 'jelek'], 'description'],
        'too long' => [['description' => str_repeat('a', 1001)], 'description'],
    ]);

    it('closes once the complaint period is over', function () {
        $order = deliveredOrder();
        Carbon::setTestNow('2026-12-13 03:00:00');

        fileComplaint($order)->assertStatus(409)->assertJson([
            'code' => 'COMPLAINT_NOT_ALLOWED',
            'message' => 'Masa komplain untuk pesanan ini sudah lewat. Hubungi kami lewat email bila masih ada kendala.',
        ]);
    });

    it('is only for delivered orders', function () {
        $shipped = deliveredOrder(until: OrderStatus::Shipped);

        fileComplaint($shipped)->assertStatus(409)->assertJsonPath('message', 'Komplain bisa diajukan setelah pesanan berstatus Diterima.');
    });

    it('takes one complaint per order', function () {
        $order = deliveredOrder();
        fileComplaint($order)->assertCreated();

        fileComplaint($order, ['category' => 'damaged'])->assertStatus(409)->assertJsonPath('message', 'Komplain untuk pesanan ini sudah dikirim.');
        expect(OrderComplaint::count())->toBe(1);
    });

    it("hides other buyers' orders", function () {
        $order = deliveredOrder();
        $stranger = Customer::factory()->create(['email' => 'lain@example.test']);

        fileComplaint($order, as: $stranger)->assertNotFound();
        expect(OrderComplaint::count())->toBe(0);
    });

    it('turns guests away', function () {
        $order = deliveredOrder();
        auth('web')->logout(); // checkout di helper masuk sebagai pembeli

        $this->postJson("/api/v1/orders/{$order->ulid}/complaint", ['category' => 'other', 'description' => 'Paket tidak sesuai pesanan.'])->assertUnauthorized();
    });
});

describe('order team handles the complaint', function () {
    it('lists open complaints in their own tab', function () {
        $withComplaint = deliveredOrder('a@example.test');
        deliveredOrder('b@example.test');
        fileComplaint($withComplaint)->assertCreated();

        $this->actingAs(complaintAdmin(), 'admin')->get('/admin/orders?status=complaint')
            ->assertInertia(fn (Assert $page) => $page
                ->has('orders.data', 1)
                ->where('orders.data.0.ulid', $withComplaint->ulid)
                ->where('orders.data.0.complaint_open', true)
                ->where('counts.complaint', 1));
    });

    it('shows the complaint on the order and needs a resolution note to complete it', function () {
        $order = deliveredOrder();
        fileComplaint($order)->assertCreated();
        $admin = complaintAdmin();

        $this->actingAs($admin, 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.complaint.category_label', 'Ukuran tidak sesuai pesanan')
                ->where('order.complaint.description', 'Ukuran yang datang L, padahal saya pesan M.')
                ->where('order.auto_complete_at', null)
                ->where('actions.complete', true));

        $this->actingAs($admin, 'admin')->post("/admin/orders/{$order->ulid}/complete", ['note' => ' '])
            ->assertSessionHasErrors(['note' => 'Tulis penyelesaian komplain; pembeli akan melihatnya.']);
        expect($order->refresh()->status)->toBe(OrderStatus::Delivered);

        Carbon::setTestNow('2026-12-12 02:00:00');
        $this->flushSession(); // masuk lagi: sesi admin berakhir setelah 30 menit diam
        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->ulid}/complete", ['note' => 'Tukar ukuran M sudah dikirim, resi 0114541800009999.'])
            ->assertSessionHasNoErrors();

        $complaint = OrderComplaint::where('order_id', $order->id)->sole();
        expect($order->refresh()->status)->toBe(OrderStatus::Completed)
            ->and($complaint->resolved_at?->toIso8601String())->toBe('2026-12-12T02:00:00+00:00')
            ->and($complaint->resolved_by)->toBe($admin->id)
            ->and($complaint->resolution_note)->toBe('Tukar ukuran M sudah dikirim, resi 0114541800009999.');

        $this->actingAs(buyerOf($order), 'web')->get("/account/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.complaint.resolution_note', 'Tukar ukuran M sudah dikirim, resi 0114541800009999.')
                ->where('order.complaint.resolved_at', '2026-12-12T02:00:00+00:00'));
        $this->actingAs($admin, 'admin')->get('/admin/orders?status=complaint')
            ->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));
        $this->actingAs($admin, 'admin')->get("/admin/orders/{$order->ulid}")
            ->assertInertia(fn (Assert $page) => $page->where('order.complaint.resolved_by', $admin->name));
    });
});
