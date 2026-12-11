<?php

declare(strict_types=1);

namespace Modules\Order\Infrastructure\Services;

use DateTimeImmutable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Order\Domain\Contracts\Exceptions\TooManyUnpaidOrders;
use Modules\Order\Domain\Contracts\NewOrder;
use Modules\Order\Domain\Contracts\NewOrderLine;
use Modules\Order\Domain\Contracts\PlacedOrder;
use Modules\Order\Domain\Contracts\PlacesOrders;
use Modules\Order\Domain\Enums\OrderStatus;
use Modules\Order\Domain\Events\OrderPlaced;
use Modules\Order\Infrastructure\Models\Order;
use Modules\Order\Infrastructure\Models\OrderItem;
use Modules\Order\Infrastructure\Models\OrderStatusHistory;

final class OrderPlacer implements PlacesOrders
{
    /** Tanpa 0/O dan 1/I agar nomor order mudah dibacakan ke CS. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly Config $config) {}

    public function place(NewOrder $order): PlacedOrder
    {
        return DB::transaction(function () use ($order): PlacedOrder {
            $this->assertFewUnpaid($order->customerId);

            $model = Order::create([
                'ulid' => strtolower((string) Str::ulid()),
                'order_number' => $this->number(),
                'customer_id' => $order->customerId,
                'voucher_id' => $order->voucherId,
                'voucher_code' => $order->voucherCode,
                'subtotal' => $order->subtotal()->amount,
                'discount_total' => $order->discountTotal->amount,
                'shipping_cost' => $order->shippingCost->amount,
                'insurance_cost' => $order->insuranceCost->amount,
                'grand_total' => $order->grandTotal()->amount,
                'total_weight_g' => $order->weightG(),
                'shipping_address' => $order->shippingAddress,
                'notes' => $order->notes,
                'payment_expires_at' => $order->paymentExpiresAt,
            ]);

            OrderItem::insert(array_map(fn (NewOrderLine $line) => [
                'order_id' => $model->id,
                'variant_id' => $line->variantId,
                'product_name' => $line->productName,
                'variant_label' => $line->variantLabel,
                'sku' => $line->sku,
                'unit_price' => $line->unitPrice->amount,
                'price_group' => $line->priceGroup,
                'qty' => $line->qty,
                'line_total' => $line->lineTotal()->amount,
                'weight_g' => $line->weightG,
            ], $order->lines));

            OrderStatusHistory::create([
                'order_id' => $model->id,
                'from_status' => null,
                'to_status' => OrderStatus::PendingPayment->value,
                'actor_type' => 'customer',
                'actor_id' => $order->customerId,
            ]);

            event(new OrderPlaced($model->id, $model->order_number));

            return new PlacedOrder(
                $model->id,
                $model->ulid,
                $model->order_number,
                $order->grandTotal(),
                DateTimeImmutable::createFromInterface($order->paymentExpiresAt),
            );
        });
    }

    /** Dikunci per pembeli sampai transaksi selesai, supaya checkout bersamaan tidak melewati batas. */
    private function assertFewUnpaid(int $customerId): void
    {
        DB::statement("SELECT pg_advisory_xact_lock(hashtext('orders.customer'), ?::int)", [$customerId]);

        $limit = (int) $this->config->get('order.max_unpaid_per_customer');
        $unpaid = Order::query()->where('customer_id', $customerId)->where('status', OrderStatus::PendingPayment->value)->count();

        if ($unpaid >= $limit) {
            throw TooManyUnpaidOrders::limit($unpaid);
        }
    }

    /** INV/YYYYMMDD/XXXXXX dengan tanggal WIB (FSD §1). Bentrok ditolak UNIQUE(order_number). */
    private function number(): string
    {
        $suffix = '';
        for ($i = 0; $i < 6; $i++) {
            $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return 'INV/'.now('Asia/Jakarta')->format('Ymd').'/'.$suffix;
    }
}
