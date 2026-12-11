<?php

declare(strict_types=1);

namespace Modules\Inventory\Infrastructure\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Domain\Contracts\VariantDirectory;
use Modules\Catalog\Domain\Contracts\VariantSnapshot;
use Modules\Identity\Domain\Contracts\AdminDirectory;
use Modules\Inventory\Domain\Contracts\StockAlerts;
use Modules\Inventory\Infrastructure\Models\InventoryStock;
use Modules\Inventory\Infrastructure\Models\StockMovement;

/**
 * Halaman Stok di panel admin (FSD §8). Nama produk dan SKU dibaca lewat kontrak Catalog,
 * nama admin lewat kontrak Identity; modul ini hanya membaca tabel stoknya sendiri.
 *
 * "Menipis" = tersedia 1..ambang (default 3, FSD §2); "habis" = tersedia 0.
 *
 * @phpstan-type StockRow array{variant_id: int, product_name: string, label: string, sku: string, image_url: string|null, purchasable: bool, on_hand: int, reserved: int, available: int, threshold: int, state: string}
 */
final class AdminStockQuery implements StockAlerts
{
    public const FILTERS = ['low', 'out'];

    private const PER_PAGE = 50;

    private const HISTORY = 100;

    private const MOVEMENT_LABELS = [
        'in' => 'Barang masuk',
        'out' => 'Terjual',
        'reserve' => 'Ditahan pesanan',
        'release' => 'Dilepas',
        'adjust' => 'Penyesuaian',
    ];

    public function __construct(
        private readonly VariantDirectory $variants,
        private readonly AdminDirectory $admins,
    ) {}

    /** @return LengthAwarePaginator<int, StockRow> */
    public function paginate(?string $filter, string $search): LengthAwarePaginator
    {
        $query = InventoryStock::query();
        $this->applyFilter($query, $filter);

        if ($search !== '') {
            $query->whereIn('variant_id', $this->variants->idsMatching($search));
        }

        $filter === null
            ? $query->orderByDesc('variant_id')
            : $query->orderByRaw('on_hand - reserved')->orderByDesc('variant_id');

        $page = $query->paginate(self::PER_PAGE)->withQueryString();
        $snapshots = $this->variants->find(array_values(array_map(fn (InventoryStock $s) => $s->variant_id, $page->items())));

        /** @var LengthAwarePaginator<int, StockRow> */
        return $page->through(fn (InventoryStock $stock) => $this->row($stock, $snapshots[$stock->variant_id] ?? null));
    }

    /** @return array{all: int, low: int, out: int} */
    public function counts(): array
    {
        $count = function (?string $filter): int {
            $query = InventoryStock::query();
            $this->applyFilter($query, $filter);

            return $query->count();
        };

        return ['all' => $count(null), 'low' => $count('low'), 'out' => $count('out')];
    }

    public function lowest(int $limit): array
    {
        $stocks = InventoryStock::query()
            ->whereRaw('on_hand - reserved <= low_stock_threshold')
            ->orderByRaw('on_hand - reserved')
            ->orderByDesc('variant_id')
            ->limit($limit)
            ->get();
        $snapshots = $this->variants->find(array_values($stocks->map(fn (InventoryStock $s) => $s->variant_id)->all()));

        return array_values($stocks->map(function (InventoryStock $stock) use ($snapshots): array {
            $row = $this->row($stock, $snapshots[$stock->variant_id] ?? null);

            return [
                'variant_id' => $row['variant_id'], 'product_name' => $row['product_name'], 'label' => $row['label'],
                'sku' => $row['sku'], 'available' => $row['available'],
            ];
        })->all());
    }

    /** @return StockRow|null */
    public function find(int $variantId): ?array
    {
        $stock = InventoryStock::query()->find($variantId);

        return $stock === null ? null : $this->row($stock, $this->variants->find([$variantId])[$variantId] ?? null);
    }

    /** @return list<array{type: string, type_label: string, qty: int, note: string|null, actor: string|null, created_at: string}> */
    public function movements(int $variantId): array
    {
        $movements = StockMovement::query()
            ->where('variant_id', $variantId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::HISTORY)
            ->get();

        $adminIds = array_values($movements
            ->filter(fn (StockMovement $m) => $m->reference_type === StockMovement::REFERENCE_ADMIN && $m->reference_id !== null)
            ->map(fn (StockMovement $m) => (int) $m->reference_id)
            ->unique()
            ->all());
        $names = $this->admins->names($adminIds);

        return array_values($movements->map(fn (StockMovement $m) => [
            'type' => $m->type,
            'type_label' => self::MOVEMENT_LABELS[$m->type] ?? $m->type,
            'qty' => $m->qty,
            'note' => $m->note,
            'actor' => $m->reference_type === StockMovement::REFERENCE_ADMIN ? ($names[(int) $m->reference_id] ?? 'Admin') : null,
            'created_at' => $m->created_at->toIso8601String(),
        ])->all());
    }

    /** @param Builder<InventoryStock> $query */
    private function applyFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'low' => $query->whereRaw('on_hand - reserved > 0')->whereRaw('on_hand - reserved <= low_stock_threshold'),
            'out' => $query->whereRaw('on_hand - reserved <= 0'),
            default => null,
        };
    }

    /** @return StockRow */
    private function row(InventoryStock $stock, ?VariantSnapshot $variant): array
    {
        $available = max(0, $stock->available());

        return [
            'variant_id' => $stock->variant_id,
            'product_name' => $variant->productName ?? 'Varian tidak ditemukan',
            'label' => $variant->label ?? '',
            'sku' => $variant->sku ?? (string) $stock->variant_id,
            'image_url' => $variant?->imageUrl,
            'purchasable' => $variant->purchasable ?? false,
            'on_hand' => $stock->on_hand,
            'reserved' => $stock->reserved,
            'available' => $available,
            'threshold' => $stock->low_stock_threshold,
            'state' => match (true) {
                $available <= 0 => 'out',
                $available <= $stock->low_stock_threshold => 'low',
                default => 'ok',
            },
        ];
    }
}
