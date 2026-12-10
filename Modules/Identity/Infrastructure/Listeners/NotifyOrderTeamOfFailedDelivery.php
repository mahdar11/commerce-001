<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Listeners;

use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\DeliveryFailed;
use Modules\Shipping\Domain\Events\ShipmentDeliveryFailed;

/** Penerima: admin aktif yang memproses order (Admin Order/CS dan Super Admin, FSD §8). */
final class NotifyOrderTeamOfFailedDelivery
{
    public function handle(ShipmentDeliveryFailed $event): void
    {
        $admins = AdminUser::permission(AdminPermission::OrdersProcess->value)
            ->where('is_active', true)
            ->get();

        Notification::send($admins, new DeliveryFailed($event->orderNumber, $event->awbNumber, $event->reason));
    }
}
