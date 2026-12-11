<?php

declare(strict_types=1);

namespace Modules\Notification\Infrastructure\Mail;

use DateTimeImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Contracts\OrderSummary;
use Modules\Order\Domain\Contracts\OrderSummaryLine;

/**
 * Dasar email order ke pembeli. Dikirim dari listener yang sudah berjalan di antrean
 * notifications, jadi email sendiri tidak diantrekan lagi.
 */
abstract class OrderMail extends Notification
{
    public function __construct(
        public readonly OrderSummary $order,
        public readonly string $customerName,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    abstract public function toMail(object $notifiable): MailMessage;

    protected function message(string $subject): MailMessage
    {
        return (new MailMessage)->subject($subject)->greeting("Halo, {$this->customerName}");
    }

    protected function withItems(MailMessage $mail): MailMessage
    {
        foreach ($this->order->lines as $line) {
            $mail->line($this->itemLine($line));
        }

        if ($this->order->discountTotal->amount > 0) {
            $label = $this->order->voucherCode === null ? 'Diskon' : "Diskon voucher {$this->order->voucherCode}";
            $mail->line("{$label} −{$this->order->discountTotal->format()}");
        }

        return $mail->line("Ongkir {$this->order->shippingCost->format()}")
            ->line("Total {$this->order->grandTotal->format()}");
    }

    protected function orderUrl(): string
    {
        return route('customer.orders.show', $this->order->ulid);
    }

    /** Waktu toko (WIB), mis. "10 Desember 2026, 11.00 WIB". */
    protected function wib(DateTimeImmutable $time): string
    {
        $local = Carbon::instance($time)->setTimezone('Asia/Jakarta');
        $local->locale('id');

        return $local->translatedFormat('j F Y, H.i').' WIB';
    }

    private function itemLine(OrderSummaryLine $line): string
    {
        $label = $line->variantLabel === '' ? '' : " ({$line->variantLabel})";

        return "{$line->qty} × {$line->productName}{$label}: {$line->lineTotal->format()}";
    }
}
