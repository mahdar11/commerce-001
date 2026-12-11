<?php

declare(strict_types=1);

namespace Modules\Order\Http\Controllers\Admin;

use Closure;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Order\Application\Admin\AdminOrderActions;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Exceptions\AdminOrderActionRejected;
use Modules\Order\Http\Requests\Admin\CancelOrderRequest;
use Modules\Order\Http\Requests\Admin\CompleteOrderRequest;
use Modules\Order\Http\Requests\Admin\ManualAwbRequest;
use Modules\Order\Http\Requests\Admin\PrintLabelsRequest;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Queries\AdminOrderQuery;
use Modules\Shipping\Domain\Contracts\Exceptions\LabelUnavailable;
use Modules\Shipping\Domain\Contracts\ShippingLabelPdf;
use Modules\Shipping\Domain\Contracts\ShippingLabels;

/**
 * Panel order admin (FSD §8). Izin tiap aksi dijaga middleware di route; flag "actions" hanya
 * untuk menampilkan tombol yang relevan.
 */
final class AdminOrderController
{
    public function __construct(
        private readonly AdminOrderQuery $query,
        private readonly AdminOrderActions $actions,
        private readonly ShippingLabels $labels,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(AdminOrderQuery::filters())],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? null;
        $search = trim((string) ($filters['q'] ?? ''));
        $canViewArchive = $this->can($request, 'orders.archive');
        abort_if($status === AdminOrderQuery::ARCHIVED && ! $canViewArchive, 403);

        return Inertia::render('Order/Admin/Orders/Index', [
            'filters' => ['status' => $status, 'q' => $search],
            'orders' => $this->query->paginate($status, $search),
            'counts' => $this->query->counts(),
            'can_print_labels' => $this->can($request, 'shipping.label'),
            'can_view_archive' => $canViewArchive,
        ]);
    }

    public function show(Request $request, string $order): Response
    {
        $model = $this->find($request, $order);
        $detail = $this->query->detail($model);
        $hasAwb = ($detail['shipment']['awb_number'] ?? null) !== null;
        $can = fn (string $permission): bool => $this->can($request, $permission);

        return Inertia::render('Order/Admin/Orders/Show', [
            'order' => $detail,
            'actions' => [
                'process' => $can('orders.process') && $model->status === OrderStatus::Paid,
                'manual_awb' => $can('shipping.manual_awb') && ! $hasAwb && in_array($model->status, [OrderStatus::Paid, OrderStatus::Processing], true),
                'ship' => $can('shipping.label') && $hasAwb && $model->status === OrderStatus::Processing,
                'label' => $can('shipping.label') && $hasAwb && in_array($model->status, AdminOrderQuery::LABEL_STATUSES, true),
                'complete' => $can('orders.process') && $model->status === OrderStatus::Delivered,
                'cancel' => $can('orders.cancel') && $model->status === OrderStatus::PendingPayment,
            ],
        ]);
    }

    /** Label A6 satu pesanan (FSD §6), dibuka di tab baru untuk dicetak. */
    public function label(Request $request, string $order): HttpResponse|RedirectResponse
    {
        $model = $this->find($request, $order);

        try {
            return $this->pdfResponse($this->labels->pdf([$model->id]));
        } catch (LabelUnavailable $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }
    }

    /** Cetak label massal: satu PDF, satu halaman per pesanan, urut sesuai pilihan admin. */
    public function labels(PrintLabelsRequest $request): HttpResponse
    {
        try {
            return $this->pdfResponse($this->labels->pdf($this->query->idsForUlids($request->ulids())));
        } catch (LabelUnavailable $e) {
            throw ValidationException::withMessages(['orders' => $e->getMessage()]);
        }
    }

    public function process(Request $request, string $order): RedirectResponse
    {
        $model = $this->find($request, $order);

        return $this->attempt(fn () => $this->actions->process($model, $this->adminId($request)), "Pesanan {$model->order_number} sedang diproses.");
    }

    public function ship(Request $request, string $order): RedirectResponse
    {
        $model = $this->find($request, $order);

        return $this->attempt(fn () => $this->actions->ship($model, $this->adminId($request)), "Pesanan {$model->order_number} ditandai sudah diserahkan ke JNE.");
    }

    public function assignAwb(ManualAwbRequest $request, string $order): RedirectResponse
    {
        $model = $this->find($request, $order);

        return $this->attempt(fn () => $this->actions->assignAwb($model, $request->awbNumber()), 'Nomor resi disimpan.');
    }

    public function complete(CompleteOrderRequest $request, string $order): RedirectResponse
    {
        $model = $this->find($request, $order);

        return $this->attempt(fn () => $this->actions->complete($model, $this->adminId($request), $request->note()), "Pesanan {$model->order_number} selesai.");
    }

    public function cancel(CancelOrderRequest $request, string $order): RedirectResponse
    {
        $model = $this->find($request, $order);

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

    private function pdfResponse(ShippingLabelPdf $pdf): HttpResponse
    {
        return new HttpResponse($pdf->content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$pdf->filename.'"',
            // Label memuat alamat dan telepon pembeli.
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Pesanan arsip dijawab 404 untuk admin tanpa izin, sama seperti pesanan yang tidak ada. */
    private function find(Request $request, string $ulid): Order
    {
        return $this->query->find($ulid, $this->can($request, 'orders.archive')) ?? abort(404);
    }

    private function can(Request $request, string $permission): bool
    {
        $admin = $request->user('admin');

        return $admin instanceof Authorizable && $admin->can($permission);
    }

    private function adminId(Request $request): int
    {
        return (int) $request->user('admin')?->getAuthIdentifier();
    }
}
