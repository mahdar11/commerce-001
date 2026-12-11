<?php

declare(strict_types=1);

namespace Modules\Order\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Order\Application\CancelOrderByCustomer;
use Modules\Order\Application\FileComplaint;
use Modules\Order\Domain\Contracts\Exceptions\InvalidOrderTransition;
use Modules\Order\Domain\Exceptions\ComplaintRejected;
use Modules\Order\Http\Requests\FileComplaintRequest;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Queries\CustomerOrders;

final class CustomerOrderController
{
    public function __construct(private readonly CustomerOrders $orders) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->orders->list($this->customerId($request)));
    }

    public function show(Request $request, string $order): JsonResponse
    {
        return response()->json(['data' => $this->orders->detail($this->own($request, $order))]);
    }

    public function cancel(Request $request, string $order, CancelOrderByCustomer $cancel): JsonResponse
    {
        $model = $this->own($request, $order);

        try {
            $cancel($model);
        } catch (InvalidOrderTransition) {
            return response()->json(['message' => 'Pesanan ini sudah tidak bisa dibatalkan.', 'code' => 'INVALID_ORDER_TRANSITION'], 409);
        }

        return response()->json(['data' => $this->orders->detail($model->refresh())]);
    }

    /** Komplain dalam masa komplain; pesanan lalu tidak diselesaikan otomatis. */
    public function complaint(FileComplaintRequest $request, string $order, FileComplaint $file): JsonResponse
    {
        $model = $this->own($request, $order);

        try {
            $file($model, $request->category(), $request->description());
        } catch (ComplaintRejected $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => 'COMPLAINT_NOT_ALLOWED'], 409);
        }

        return response()->json(['data' => $this->orders->detail($model->refresh())], 201);
    }

    /** Order orang lain dijawab 404, sama dengan order yang tidak ada (AC-08). */
    private function own(Request $request, string $ulid): Order
    {
        return $this->orders->find($this->customerId($request), $ulid) ?? abort(404);
    }

    private function customerId(Request $request): int
    {
        return (int) $request->user('web')?->getAuthIdentifier();
    }
}
