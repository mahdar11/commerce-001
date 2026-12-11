<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Listeners;

use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\ComplaintReceived;
use Modules\Order\Domain\Events\ComplaintFiled;

/** Penerima: admin aktif yang memproses order (Admin Order/CS dan Super Admin, FSD §8). */
final class NotifyOrderTeamOfComplaint
{
    public function handle(ComplaintFiled $event): void
    {
        $admins = AdminUser::permission(AdminPermission::OrdersProcess->value)
            ->where('is_active', true)
            ->get();

        Notification::send($admins, new ComplaintReceived($event->orderUlid, $event->orderNumber, $event->categoryLabel, $event->description));
    }
}
