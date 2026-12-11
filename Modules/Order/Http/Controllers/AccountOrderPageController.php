<?php

declare(strict_types=1);

namespace Modules\Order\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Order\Domain\Enums\ComplaintCategory;
use Modules\Order\Infrastructure\Queries\CustomerOrders;

/**
 * Halaman riwayat dan detail order di akun pembeli. Detail juga tujuan redirect dari Xendit;
 * status di sana hanya dibaca, tidak pernah diubah oleh kunjungan (aturan 4 di CLAUDE.md).
 */
final class AccountOrderPageController
{
    public function __construct(private readonly CustomerOrders $orders) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Order/Account/Index', [
            'orders' => $this->orders->list($this->customerId($request)),
        ]);
    }

    /** Order orang lain dijawab 404, sama dengan order yang tidak ada (AC-08). */
    public function show(Request $request, string $order): Response
    {
        $model = $this->orders->find($this->customerId($request), $order) ?? abort(404);

        return Inertia::render('Order/Account/Show', [
            'order' => $this->orders->detail($model),
            'complaint_categories' => array_map(
                fn (ComplaintCategory $category) => ['value' => $category->value, 'label' => $category->label()],
                ComplaintCategory::cases(),
            ),
        ]);
    }

    private function customerId(Request $request): int
    {
        return (int) $request->user('web')?->getAuthIdentifier();
    }
}
