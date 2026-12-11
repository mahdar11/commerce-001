<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Modules\Identity\Domain\Enums\AdminPermission;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Identity\Infrastructure\Notifications\PaymentNeedsAttention;
use Modules\Payment\Domain\Events\PaymentNeedsReview;

/** Penerima: admin aktif yang memproses order (Admin Order/CS dan Super Admin, FSD §8). */
final class NotifyOrderTeamOfPaymentProblem implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(PaymentNeedsReview $event): void
    {
        $admins = AdminUser::permission(AdminPermission::OrdersProcess->value)
            ->where('is_active', true)
            ->get();

        Notification::send($admins, new PaymentNeedsAttention($event->orderNumber, $event->invoiceId, $event->amount, $event->problem, $event->action));
    }
}
