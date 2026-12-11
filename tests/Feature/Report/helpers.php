<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Services\OrderStateMachine;

function reportAdmin(AdminRole $role = AdminRole::SuperAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** Order yang dibuat $placedAt (UTC) dan dibayar $paidAt; tanpa $variant: gamis Rp150.000. Waktu test dikembalikan. */
function paidOrder(string $paidAt, int $qty = 1, ?ProductVariant $variant = null, ?string $voucher = null, ?string $placedAt = null): Order
{
    $now = Carbon::getTestNow();
    Carbon::setTestNow($placedAt ?? $paidAt);
    [$customer, $address] = buyerWithAddress(Customer::factory()->create());
    addToCart($customer, $variant ?? sellableVariant(price: 150_000), $qty);
    $ulid = checkout($customer, ['address_id' => $address->id, 'shipping_service' => 'REG', ...($voucher === null ? [] : ['voucher_code' => $voucher])])
        ->assertCreated()->json('data.ulid');
    $order = Order::where('ulid', $ulid)->sole();

    Carbon::setTestNow($paidAt);
    app(OrderStateMachine::class)->transition($order->id, OrderStatus::PendingPayment, OrderStatus::Paid, 'payment', null);
    Carbon::setTestNow($now);
    auth('web')->logout();

    return $order->refresh();
}
