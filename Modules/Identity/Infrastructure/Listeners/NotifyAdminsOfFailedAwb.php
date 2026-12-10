<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Listeners;

use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\AwbCreationFailed;
use Modules\Shipping\Domain\Events\ShipmentAwbFailed;

/** Penerima: admin aktif yang boleh memasukkan resi manual (FSD §8). */
final class NotifyAdminsOfFailedAwb
{
    public function handle(ShipmentAwbFailed $event): void
    {
        $admins = AdminUser::permission(AdminPermission::ShippingManualAwb->value)
            ->where('is_active', true)
            ->get();

        Notification::send($admins, new AwbCreationFailed($event->orderNumber, $event->reason));
    }
}
