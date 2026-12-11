<?php

declare(strict_types=1);

namespace Modules\Order\Application;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Enums\ComplaintCategory;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Events\ComplaintFiled;
use Modules\Order\Domain\Exceptions\ComplaintRejected;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderComplaint;

/**
 * Komplain pembeli selama masa komplain. Baris order dikunci, sama seperti orders:auto-complete,
 * jadi komplain yang masuk bersamaan dengan penyelesaian otomatis tidak bisa terlewat: salah satu
 * menunggu yang lain lalu melihat hasilnya.
 */
final class FileComplaint
{
    public function __construct(
        private readonly CompletionSchedule $schedule,
        private readonly ConnectionInterface $db,
        private readonly Dispatcher $events,
    ) {}

    /** @throws ComplaintRejected */
    public function __invoke(Order $order, ComplaintCategory $category, string $description): OrderComplaint
    {
        return $this->db->transaction(function () use ($order, $category, $description): OrderComplaint {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Delivered) {
                throw ComplaintRejected::notDelivered();
            }
            $deadline = $this->schedule->deadline($locked);
            if ($deadline === null || ! Carbon::now()->lessThan($deadline)) {
                throw ComplaintRejected::periodOver();
            }
            if (OrderComplaint::query()->where('order_id', $locked->id)->exists()) {
                throw ComplaintRejected::alreadyFiled();
            }

            $complaint = OrderComplaint::create([
                'order_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'category' => $category,
                'description' => $description,
            ]);

            $this->events->dispatch(new ComplaintFiled($locked->id, $locked->ulid, $locked->order_number, $category->label(), $description));

            return $complaint;
        });
    }
}
