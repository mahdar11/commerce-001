<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use Modules\Customer\Domain\Contracts\AccountDeletionBlocker;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;

/** Akun tidak dihapus selama pembeli masih perlu dihubungi: pesanan berjalan atau komplain terbuka. */
final class OngoingOrdersBlockDeletion implements AccountDeletionBlocker
{
    public function reason(int $customerId): ?string
    {
        $ongoing = Order::query()
            ->where('customer_id', $customerId)
            ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value, OrderStatus::Expired->value])
            ->count();

        if ($ongoing > 0) {
            return "Masih ada {$ongoing} pesanan yang belum selesai. Tunggu sampai selesai, atau batalkan bila belum dibayar.";
        }

        return OrderComplaint::query()->where('customer_id', $customerId)->whereNull('resolved_at')->exists()
            ? 'Masih ada komplain yang belum diselesaikan.'
            : null;
    }
}
