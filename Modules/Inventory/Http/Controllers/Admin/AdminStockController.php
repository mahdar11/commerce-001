<?php

declare(strict_types=1);

namespace Modules\Inventory\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Domain\Contracts\AdjustsStock;
use Modules\Inventory\Domain\Contracts\Exceptions\StockAdjustmentRejected;
use Modules\Inventory\Domain\Contracts\ReceivesStock;
use Modules\Inventory\Http\Requests\Admin\AdjustStockRequest;
use Modules\Inventory\Http\Requests\Admin\ReceiveStockRequest;
use Modules\Inventory\Infrastructure\Queries\AdminStockQuery;

/** Halaman Stok (FSD §8): barang masuk dan stock opname per varian, dengan riwayat mutasi. */
final class AdminStockController
{
    public function __construct(private readonly AdminStockQuery $query) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'filter' => ['nullable', Rule::in(AdminStockQuery::FILTERS)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $filter = $filters['filter'] ?? null;
        $search = trim((string) ($filters['q'] ?? ''));

        return Inertia::render('Inventory/Admin/Stock/Index', [
            'filters' => ['filter' => $filter, 'q' => $search],
            'stocks' => $this->query->paginate($filter, $search),
            'counts' => $this->query->counts(),
        ]);
    }

    public function show(int $variant): Response
    {
        return Inertia::render('Inventory/Admin/Stock/Show', [
            'stock' => $this->query->find($variant) ?? abort(404),
            'movements' => $this->query->movements($variant),
        ]);
    }

    public function receive(ReceiveStockRequest $request, int $variant, ReceivesStock $stock): RedirectResponse
    {
        $row = $this->query->find($variant) ?? abort(404);
        $onHand = $stock->receive($variant, $request->qty(), $request->note(), $this->adminId($request));

        return back()->with('flash.success', "Stok {$row['sku']} bertambah {$request->qty()}. Stok fisik sekarang {$onHand}.");
    }

    public function adjust(AdjustStockRequest $request, int $variant, AdjustsStock $stock): RedirectResponse
    {
        $row = $this->query->find($variant) ?? abort(404);

        try {
            $delta = $stock->setCounted($variant, $request->counted(), $request->expectedOnHand(), $request->reason(), $this->adminId($request));
        } catch (StockAdjustmentRejected $e) {
            return back()->withErrors(['counted' => $e->getMessage()]);
        }

        $difference = $delta > 0 ? "+{$delta}" : '−'.abs($delta);

        return back()->with('flash.success', "Stok fisik {$row['sku']} disesuaikan dari {$request->expectedOnHand()} menjadi {$request->counted()} ({$difference}).");
    }

    private function adminId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
