<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Shipping\Application\SyncTracking;

/**
 * Terjadwal tiap 2 jam (FSD §6): satu TrackShipmentJob per kiriman yang masih berjalan, agar satu
 * resi yang lambat atau error tidak menahan yang lain.
 */
final class SyncJneTrackingJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $uniqueFor = 3600;

    public function __construct()
    {
        $this->onQueue('shipping');
    }

    public function handle(SyncTracking $sync): void
    {
        foreach ($sync->dueShipmentIds() as $shipmentId) {
            TrackShipmentJob::dispatch($shipmentId);
        }
    }
}
