<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Shipping\Application\SyncTracking;

/** Sinkron tracking satu kiriman. Kurir yang tidak bisa dihubungi dicoba lagi di jadwal berikutnya. */
final class TrackShipmentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $shipmentId)
    {
        $this->onQueue('shipping');
    }

    public function uniqueId(): string
    {
        return (string) $this->shipmentId;
    }

    public function handle(SyncTracking $sync): void
    {
        $sync->syncShipment($this->shipmentId);
    }
}
