<?php

declare(strict_types=1);

namespace Modules\Report\Application;

use DateTimeZone;
use Modules\Order\Domain\Contracts\SalesFigures;
use Modules\Report\Domain\ValueObjects\ReportPeriod;

/**
 * Ekspor penjualan (FR-17). Pemisah titik koma dan BOM UTF-8 agar langsung terbuka rapi di Excel
 * berbahasa Indonesia; Google Sheets mengenali keduanya.
 */
final class SalesCsv
{
    private const HEADER = ['Nomor pesanan', 'Dibayar (WIB)', 'Status', 'Jumlah barang', 'Harga barang', 'Diskon', 'Kode voucher', 'Ongkir', 'Asuransi', 'Total'];

    public function __construct(private readonly SalesFigures $sales) {}

    /** @param resource $output */
    public function write(ReportPeriod $period, $output): void
    {
        fwrite($output, "\u{FEFF}");
        $this->row($output, self::HEADER);
        $zone = new DateTimeZone(ReportPeriod::TIMEZONE);

        foreach ($this->sales->orders($period->from(), $period->until()) as $order) {
            $this->row($output, [
                $order->number,
                $order->paidAt->setTimezone($zone)->format('Y-m-d H:i'),
                $order->statusLabel,
                $order->units,
                $order->goods->amount,
                $order->discount->amount,
                (string) $order->voucherCode,
                $order->shipping->amount,
                $order->insurance->amount,
                $order->total->amount,
            ]);
        }
    }

    /**
     * @param  resource  $output
     * @param  list<int|string>  $fields
     */
    private function row($output, array $fields): void
    {
        fputcsv($output, $fields, separator: ';', enclosure: '"', escape: '');
    }
}
