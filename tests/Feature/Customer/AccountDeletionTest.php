<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Customer\Domain\Contracts\CustomerProfiles;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerAddress;
use Modules\Customer\Infrastructure\Models\ResellerApplication;
use Modules\Customer\Infrastructure\Models\WishlistItem;
use Modules\Customer\Infrastructure\Notifications\AccountDeleted;
use Modules\Customer\Infrastructure\Notifications\AccountDeletionScheduled;
use Modules\Customer\Infrastructure\Notifications\ConfirmAccountDeletion;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;
use Modules\Shipping\Infrastructure\Jobs\CreateJneAwbJob;

const ONGOING_ORDER = 'Masih ada 1 pesanan yang belum selesai. Tunggu sampai selesai, atau batalkan bila belum dibayar.';

beforeEach(function () {
    Sleep::fake();
    Carbon::setTestNow('2026-12-10 03:00:00');
    config([
        'shipping.driver' => 'flat',
        'shipping.packing_weight_g' => 100,
        'services.xendit' => ['base_url' => 'https://api.xendit.test', 'secret_key' => '', 'callback_token' => 'token-callback', 'timeout' => 10],
    ]);
    Http::fake();
    Notification::fake();
    Queue::fake([CreateJneAwbJob::class]);
});

afterEach(fn () => Carbon::setTestNow());

/** Tautan konfirmasi persis seperti di email. */
function deletionLink(Customer $customer): string
{
    return (string) (new ConfirmAccountDeletion)->toMail($customer)->actionUrl;
}

/** Pembeli menekan tombol hapus, lalu masa tunggu 3 hari lewat. */
function deleteAfterGrace(Customer $customer): void
{
    test()->actingAs($customer, 'web')->delete(deletionLink($customer))->assertRedirect('/login')->assertSessionHasNoErrors();
    test()->travel(3)->days();
    test()->artisan('customers:delete-scheduled')->assertSuccessful();
}

/** Akun yang sedang dalam masa tunggu. */
function pendingDeletion(string $at = '2026-12-13 03:00:00'): Customer
{
    $customer = Customer::factory()->create(['email' => 'siti@example.test']);
    $customer->forceFill(['deletion_scheduled_at' => $at])->save();

    return $customer->refresh();
}

describe('asking to delete the account (NFR-10, UU PDP)', function () {
    it('explains the deletion and emails a confirmation link without deleting anything yet', function () {
        $customer = Customer::factory()->create(['email' => 'siti@example.test']);
        $this->actingAs($customer, 'web')->get('/account/delete')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Account/Delete')
                ->where('email', 'siti@example.test')
                ->where('blockers', []));

        $this->actingAs($customer, 'web')->from('/account/delete')->post('/account/delete')
            ->assertRedirect('/account/delete')
            ->assertSessionHas('flash.success', 'Link konfirmasi sudah dikirim ke siti@example.test. Link berlaku 60 menit.');

        expect($customer->refresh()->trashed())->toBeFalse()
            ->and(new ConfirmAccountDeletion)->toBeInstanceOf(ShouldQueue::class);
        Notification::assertSentTo($customer, ConfirmAccountDeletion::class);
        // Link memakai ulid, bukan id angka.
        expect(deletionLink($customer))->toContain("/account/delete/{$customer->ulid}/")->toContain('signature=');
    });

    it('needs a login and is limited', function () {
        $this->get('/account/delete')->assertRedirect('/login');
        $this->post('/account/delete')->assertRedirect('/login');

        $customer = Customer::factory()->create();
        foreach (range(1, 6) as $_) {
            $this->actingAs($customer, 'web')->post('/account/delete');
        }
        $this->actingAs($customer, 'web')->post('/account/delete')->assertStatus(429);
    });

    it('does not send a link while an order is still running', function () {
        $order = deliveredOrder();
        $customer = Customer::findOrFail($order->customer_id);

        $this->actingAs($customer, 'web')->get('/account/delete')
            ->assertInertia(fn (Assert $page) => $page->where('blockers', [ONGOING_ORDER]));
        $this->actingAs($customer, 'web')->post('/account/delete')->assertSessionHasErrors(['account' => ONGOING_ORDER]);

        Notification::assertNotSentTo($customer, ConfirmAccountDeletion::class);
    });
});

describe('confirming from the email', function () {
    it('shows a last confirmation; opening the link alone deletes nothing', function () {
        $customer = Customer::factory()->create();
        $link = deletionLink($customer);

        $this->actingAs($customer, 'web')->get($link)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Account/DeleteConfirm')
                ->where('blockers', [])
                ->where('action', fn (string $action) => str_starts_with($action, "/account/delete/{$customer->ulid}/") && str_contains($action, 'signature=')));

        expect($customer->refresh()->trashed())->toBeFalse();
    });

    it('deactivates the account for three days instead of deleting it right away', function () {
        [$customer, $address] = buyerWithAddress(Customer::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.test']));

        $this->actingAs($customer, 'web')->delete(deletionLink($customer))
            ->assertRedirect('/login')
            ->assertSessionHas('flash.success', 'Akun Anda dinonaktifkan dan akan dihapus pada 13 Desember 2026 pukul 10.00 WIB. Masuk sebelum itu bila ingin membatalkan.');

        expect(Auth::guard('web')->check())->toBeFalse()
            ->and($customer->refresh()->deletion_scheduled_at?->toIso8601String())->toBe('2026-12-13T03:00:00+00:00')
            ->and($customer->name)->toBe('Siti Aminah')
            ->and($address->refresh()->exists)->toBeTrue()
            ->and(new AccountDeletionScheduled)->toBeInstanceOf(ShouldQueue::class);
        Notification::assertSentTo($customer, AccountDeletionScheduled::class, fn (AccountDeletionScheduled $n) => str_contains(
            implode(' ', $n->toMail($customer)->introLines), '13 Desember 2026 pukul 10.00 WIB',
        ) && $n->toMail($customer)->actionUrl === route('customer.login'));
        Notification::assertNothingSentTo(new AnonymousNotifiable);
    });

    it('removes the personal data after three days and confirms by email', function () {
        [$customer] = buyerWithAddress(Customer::factory()->create([
            'name' => 'Siti Aminah', 'email' => 'siti@example.test', 'phone' => '081234567890', 'password' => 'rahasia-123',
        ]));
        $customer->forceFill(['google_id' => '109876543210', 'remember_token' => 'token-lama'])->save();
        $variant = sellableVariant();
        addToCart($customer, $variant, 1);
        WishlistItem::query()->create(['customer_id' => $customer->id, 'product_id' => $variant->product_id]);
        ResellerApplication::factory()->for($customer)->create();
        DB::table('password_reset_tokens')->insert(['email' => 'siti@example.test', 'token' => 'x', 'created_at' => now()]);

        deleteAfterGrace($customer);

        expect(Auth::guard('web')->check())->toBeFalse()
            ->and(Customer::query()->find($customer->id))->toBeNull()
            ->and(CustomerAddress::count() + WishlistItem::count() + ResellerApplication::count())->toBe(0)
            ->and(DB::table('carts')->count() + DB::table('cart_items')->count())->toBe(0)
            ->and(DB::table('password_reset_tokens')->count())->toBe(0);

        // Baris tetap ada (dirujuk pesanan), tanpa data yang menunjuk ke orangnya.
        $row = (array) DB::table('customers')->find($customer->id);
        expect($row['deleted_at'])->not->toBeNull()
            ->and($row['name'])->toBe('Akun dihapus')
            ->and($row['email'])->toBe("deleted-{$customer->ulid}@deleted.invalid")
            ->and([$row['phone'], $row['google_id'], $row['email_verified_at']])->toBe([null, null, null])
            ->and($row['remember_token'])->not->toBe('token-lama')
            ->and(Hash::check('rahasia-123', $row['password']))->toBeFalse();

        Notification::assertSentOnDemand(AccountDeleted::class, fn ($n, array $channels, AnonymousNotifiable $to) => $to->routes['mail'] === 'siti@example.test');
    });

    it('keeps finished orders for bookkeeping, and admins can still open them', function () {
        $this->seed(AdminRbacSeeder::class);
        $order = deliveredOrder();
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value]);
        $customer = Customer::findOrFail($order->customer_id);

        deleteAfterGrace($customer);

        expect($order->refresh()->customer_id)->toBe($customer->id)
            ->and($order->shipping_address)->not->toBeEmpty()
            ->and(app(CustomerProfiles::class)->find($customer->id))->toBeNull();
        $this->actingAs(AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create(), 'admin')
            ->get("/admin/orders/{$order->ulid}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('order.customer', null));
    });

    it('lets the same email register again as a fresh account', function () {
        $customer = Customer::factory()->create(['email' => 'siti@example.test']);
        deleteAfterGrace($customer);

        $this->post('/register', [
            'name' => 'Siti', 'email' => 'siti@example.test', 'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123',
        ])->assertSessionHasNoErrors();

        expect(Customer::where('email', 'siti@example.test')->sole()->id)->not->toBe($customer->id);
    });

    it('refuses when an order was placed after the link was sent', function (OrderStatus $status, bool $blocked) {
        $order = deliveredOrder();
        Order::query()->whereKey($order->id)->update(['status' => $status->value]);
        $customer = Customer::findOrFail($order->customer_id);

        $response = $this->actingAs($customer, 'web')->delete(deletionLink($customer));

        $blocked ? $response->assertSessionHasErrors(['account' => ONGOING_ORDER]) : $response->assertSessionHasNoErrors();
        expect($customer->refresh()->deletion_scheduled_at !== null)->toBe(! $blocked);
    })->with([
        'pending payment' => [OrderStatus::PendingPayment, true],
        'paid' => [OrderStatus::Paid, true],
        'processing' => [OrderStatus::Processing, true],
        'shipped' => [OrderStatus::Shipped, true],
        'delivered' => [OrderStatus::Delivered, true],
        'delivery failed' => [OrderStatus::DeliveryFailed, true],
        'completed' => [OrderStatus::Completed, false],
        'cancelled' => [OrderStatus::Cancelled, false],
        'expired' => [OrderStatus::Expired, false],
    ]);

    it('refuses while a complaint is open', function () {
        $order = deliveredOrder();
        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value]);
        $customer = Customer::findOrFail($order->customer_id);
        OrderComplaint::query()->create(['order_id' => $order->id, 'customer_id' => $customer->id, 'category' => 'damaged', 'description' => 'Sobek di lengan.']);

        $this->actingAs($customer, 'web')->delete(deletionLink($customer))
            ->assertSessionHasErrors(['account' => 'Masih ada komplain yang belum diselesaikan.']);
    });
});

describe('the confirmation link (T2, T9)', function () {
    it('only works for its own account', function () {
        $victim = Customer::factory()->create();

        $this->actingAs(Customer::factory()->create(), 'web')->delete(deletionLink($victim))->assertForbidden();
        Auth::guard('web')->logout();
        $this->delete(deletionLink($victim))->assertRedirect('/login');

        expect(Customer::count())->toBe(2);
    });

    it('is rejected when altered, unsigned, or expired', function () {
        $customer = Customer::factory()->create();
        $link = deletionLink($customer);
        $this->actingAs($customer, 'web');

        $this->delete($link.'x')->assertForbidden();
        $this->delete(strtok($link, '?'))->assertForbidden();
        $this->travel(61)->minutes();
        $this->delete($link)->assertForbidden();

        expect($customer->refresh()->trashed())->toBeFalse();
    });

    it('stops working once the email changes', function () {
        $customer = Customer::factory()->create();
        $link = deletionLink($customer);
        $customer->update(['email' => 'baru@example.test']);

        $this->actingAs($customer->refresh(), 'web')->delete($link)->assertForbidden();
    });
});

describe('the three days before deletion', function () {
    it('only offers to cancel or sign out, on every page', function (string $path) {
        $this->actingAs(pendingDeletion(), 'web')->get($path)->assertRedirect('/account/deletion');
    })->with(['/', '/cart', '/search', '/login', '/account', '/account/orders', '/account/addresses', '/account/delete']);

    it('refuses API calls and writes too', function () {
        $variant = sellableVariant();
        $customer = pendingDeletion();

        $this->actingAs($customer, 'web')->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1])
            ->assertForbidden()->assertJson(['message' => 'Akun ini sedang menunggu dihapus.']);
        $this->actingAs($customer, 'web')->post('/account/delete')->assertRedirect('/account/deletion');
        expect(DB::table('cart_items')->count())->toBe(0);
    });

    it('shows when the account will be deleted', function () {
        $this->actingAs(pendingDeletion(), 'web')->get('/account/deletion')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Account/DeletionPending')
                ->where('email', 'siti@example.test')
                ->where('scheduled_at', '2026-12-13T03:00:00+00:00'));

        $this->actingAs(Customer::factory()->create(), 'web')->get('/account/deletion')->assertRedirect('/account');
    });

    it('lets the buyer sign in and cancel, and the account works as before', function () {
        $customer = pendingDeletion();
        $customer->update(['password' => 'rahasia-123']);
        $this->post('/login', ['email' => 'siti@example.test', 'password' => 'rahasia-123'])->assertSessionHasNoErrors();

        $this->post('/account/deletion/cancel')
            ->assertRedirect('/account')
            ->assertSessionHas('flash.success', 'Penghapusan dibatalkan. Akun Anda aktif kembali.');
        expect($customer->refresh()->deletion_scheduled_at)->toBeNull();

        $this->actingAs($customer, 'web')->get('/account')->assertOk();
        $this->travel(4)->days();
        $this->artisan('customers:delete-scheduled')->assertSuccessful();
        expect($customer->refresh()->trashed())->toBeFalse();
    });

    it('lets the buyer sign out', function () {
        $this->actingAs(pendingDeletion(), 'web')->post('/logout')->assertRedirect('/');
        expect(Auth::guard('web')->check())->toBeFalse();
    });

    it('needs a login to cancel, and only cancels its own account', function () {
        $customer = pendingDeletion();
        $this->post('/account/deletion/cancel')->assertRedirect('/login');
        $this->actingAs(Customer::factory()->create(), 'web')->post('/account/deletion/cancel')->assertRedirect('/account');

        expect($customer->refresh()->deletion_scheduled_at)->not->toBeNull();
    });

    it('does not get in the way of the admin panel in the same browser', function () {
        $this->seed(AdminRbacSeeder::class);
        $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();

        $this->actingAs(pendingDeletion(), 'web')->actingAs($admin, 'admin')->get('/admin')->assertOk();
    });

    it('deletes only once the three days are over', function (string $now, bool $deleted) {
        $customer = pendingDeletion();
        Carbon::setTestNow($now);
        $this->artisan('customers:delete-scheduled')->assertSuccessful();

        expect(Customer::withTrashed()->find($customer->id)?->trashed())->toBe($deleted);
    })->with([
        'a second early' => ['2026-12-13 02:59:59', false],
        'on time' => ['2026-12-13 03:00:00', true],
    ]);

    it('waits when an order still needs handling, without holding up other accounts', function () {
        $order = deliveredOrder('budi@example.test');
        Customer::whereKey($order->customer_id)->update(['deletion_scheduled_at' => '2026-12-12 00:00:00']);
        $other = pendingDeletion();
        Carbon::setTestNow('2026-12-14 03:00:00');

        $this->artisan('customers:delete-scheduled')->assertSuccessful();
        expect(Customer::find($order->customer_id))->not->toBeNull()
            ->and(Customer::find($other->id))->toBeNull();

        Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Completed->value]);
        $this->artisan('customers:delete-scheduled')->assertSuccessful();
        expect(Customer::find($order->customer_id))->toBeNull();
    });

    it('runs every hour', function () {
        $this->artisan('schedule:list')->expectsOutputToContain('customers:delete-scheduled');
    });
});

it('ends sessions on other devices and keeps an admin session in this browser', function () {
    $this->seed(AdminRbacSeeder::class);
    $customer = Customer::factory()->create();
    $admin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();

    $this->actingAs($admin, 'admin')->actingAs($customer, 'web')->delete(deletionLink($customer));
    $this->travel(3)->days();
    $this->artisan('customers:delete-scheduled');

    // Provider tidak lagi menemukan pembeli ini, jadi sesi mana pun miliknya dianggap tamu.
    expect(Auth::guard('web')->getProvider()->retrieveById($customer->id))->toBeNull()
        ->and(Auth::guard('admin')->id())->toBe($admin->id);
});
