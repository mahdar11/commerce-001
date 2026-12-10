<?php

declare(strict_types=1);

namespace Modules\Shipping\Console;

use Illuminate\Console\Command;
use Modules\Shipping\Application\SyncTracking;
use Modules\Shipping\Domain\Contracts\ShipmentSummary;

/** Menjalankan sinkron tracking sekarang juga, tanpa antrean (mis. untuk mencoba di lokal). */
final class SyncShipmentTracking extends Command
{
    protected $signature = 'shipping:sync-tracking';

    protected $description = 'Ambil status terbaru semua kiriman yang sudah diserahkan ke kurir';

    public function handle(SyncTracking $sync): int
    {
        $ids = $sync->dueShipmentIds();

        foreach ($ids as $id) {
            $result = $sync->syncShipment($id);
            $label = $result['reachable'] ? ShipmentSummary::labelFor($result['status']) : 'kurir tidak bisa dihubungi, dicoba lagi nanti';
            $this->line(($result['awb'] ?? "kiriman #{$id}").": {$label}");
        }

        $this->info(count($ids).' kiriman diperiksa.');

        return self::SUCCESS;
    }
}
