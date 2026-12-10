<?php

declare(strict_types=1);

namespace Modules\Notification\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Notification\Infrastructure\Listeners\SendOrderEmails;
use Modules\Order\Domain\Events\OrderCancelled;
use Modules\Order\Domain\Events\OrderCompleted;
use Modules\Order\Domain\Events\OrderExpired;
use Modules\Order\Domain\Events\OrderPaid;
use Modules\Order\Domain\Events\OrderPlaced;
use Modules\Shipping\Domain\Events\ShipmentAwbCreated;
use Modules\Shipping\Domain\Events\ShipmentDelivered;

/** Notifikasi ke pembeli (FSD §9). Modul ini hanya mendengar event dan membaca lewat kontrak. */
final class NotificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(
            [OrderPlaced::class, OrderPaid::class, OrderCancelled::class, OrderExpired::class, OrderCompleted::class, ShipmentAwbCreated::class, ShipmentDelivered::class],
            SendOrderEmails::class,
        );
    }
}
