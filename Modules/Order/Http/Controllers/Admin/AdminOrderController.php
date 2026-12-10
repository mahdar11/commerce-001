<?php

declare(strict_types=1);

namespace Modules\Order\Http\Controllers\Admin;

use Closure;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Order\Application\Admin\AdminOrderActions;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Exceptions\AdminOrderActionRejected;
use Modules\Order\Http\Requests\Admin\CancelOrderRequest;
use Modules\Order\Http\Requests\Admin\ManualAwbRequest;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Queries\AdminOrderQuery;

/**
 * Panel order admin (FSD §8). Izin tiap aksi dijaga middleware di route; flag "actions" hanya
 * untuk menampilkan tombol yang relevan.
 */
final class AdminOrderController
{
    public function __construct(
        private readonly AdminOrderQuery $query,
        private readonly AdminOrderActions $actions,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(AdminOrderQuery::filters())],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? null;
        $search = trim((string) ($filters['q'] ?? ''));

        return Inertia::render('Order/Admin/Orders/Index', [
            'filters' => ['status' => $status, 'q' => $search],
            'orders' => $this->query->paginate($status, $search),
            'counts' => $this->query->counts(),
        ]);
    }

    public function show(Request $request, string $order): Response
    {
        $model = $this->find($order);
        $detail = $this->query->detail($model);
        $hasAwb = ($detail['shipment']['awb_number'] ?? null) !== null;
        $can = fn (string $permission): bool => ($admin = $request->user('admin')) instanceof Authorizable && $admin->can($permission);

        return Inertia::render('Order/Admin/Orders/Show', [
            'order' => $detail,
            'actions' => [
                'process' => $can('orders.process') && $model->status === OrderStatus::Paid,
                'manual_awb' => $can('shipping.manual_awb') && ! $hasAwb && in_array($model->status, [OrderStatus::Paid, OrderStatus::Processing], true),
                'ship' => $can('shipping.label') && $hasAwb && $model->status === OrderStatus::Processing,
                'cancel' => $can('orders.cancel') && $model->status === OrderStatus::PendingPayment,
            ],
        ]);
    }

    public function process(Request $request, string $order): RedirectResponse
    {
        $model = $this->find($order);

        return $this->attempt(fn () => $this->actions->process($model, $this->adminId($request)), "Pesanan {$model->order_number} sedang diproses.");
    }

    public function ship(Request $request, string $order): RedirectResponse
    {
        $model = $this->find($order);

        return $this->attempt(fn () => $this->actions->ship($model, $this->adminId($request)), "Pesanan {$model->order_number} ditandai sudah diserahkan ke JNE.");
    }

    public function assignAwb(ManualAwbRequest $request, string $order): RedirectResponse
    {
        $model = $this->find($order);

        return $this->attempt(fn () => $this->actions->assignAwb($model, $request->awbNumber()), 'Nomor resi disimpan.');
    }

    public function cancel(CancelOrderRequest $request, string $order): RedirectResponse
    {
        $model = $this->find($order);

        return $this->attempt(fn () => $this->actions->cancel($model, $this->adminId($request), $request->reason()), "Pesanan {$model->order_number} dibatalkan.");
    }

    private function attempt(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (AdminOrderActionRejected $e) {
            return back()->withErrors([$e->field => $e->getMessage()]);
        }

        return back()->with('flash.success', $success);
    }

    private function find(string $ulid): Order
    {
        return $this->query->find($ulid) ?? abort(404);
    }

    private function adminId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
