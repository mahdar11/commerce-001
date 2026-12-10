<?php

declare(strict_types=1);

namespace Modules\Shipping\Infrastructure\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Carbon;
use Modules\Order\Domain\Contracts\ShippableOrder;
use Modules\Order\Domain\Contracts\ShippableOrders;
use Modules\Shipping\Domain\Contracts\Exceptions\LabelUnavailable;
use Modules\Shipping\Domain\Contracts\ShippingLabelPdf;
use Modules\Shipping\Domain\Contracts\ShippingLabels;
use Modules\Shipping\Infrastructure\Labels\LabelData;
use Modules\Shipping\Infrastructure\Models\Shipment;
use Picqer\Barcode\Types\TypeCode128;

/**
 * Label A6 lewat dompdf. Label satu order disimpan di disk privat (shipments.label_path) dan dipakai
 * lagi saat dicetak ulang: isinya sama dengan data resi di JNE walau data pengirim di config berubah.
 * Cetak massal digambar langsung tanpa disimpan.
 */
final class PdfShippingLabels implements ShippingLabels
{
    /** Lebar barcode maksimum di area cetak A6 (105 mm − margin). */
    private const BARCODE_MAX_MM = 80.0;

    /** Lebar satu modul Code128; 0,5 mm terbaca printer thermal 203 dpi. */
    private const MODULE_MAX_MM = 0.5;

    /** Batas panjang (karakter) sebelum label memakai huruf kecil. */
    private const COMPACT_NAME = 40;

    private const COMPACT_ADDRESS = 110;

    public function __construct(
        private readonly ShippableOrders $orders,
        private readonly FilesystemFactory $storage,
        private readonly Repository $config,
        private readonly ViewFactory $view,
    ) {}

    public function pdf(array $orderIds): ShippingLabelPdf
    {
        $prepared = $this->prepare($orderIds);
        if (count($prepared) > 1) {
            return new ShippingLabelPdf(
                $this->render(array_map(fn (array $row): LabelData => $this->labelData($row[0], $row[1]), $prepared)),
                'label-'.Carbon::now('Asia/Jakarta')->format('Ymd-His').'.pdf',
            );
        }

        [$shipment, $order] = $prepared[0];
        $awb = (string) $shipment->awb_number;
        $disk = $this->disk();
        if ($shipment->label_path !== null && $disk->exists($shipment->label_path)) {
            return new ShippingLabelPdf((string) $disk->get($shipment->label_path), "label-{$awb}.pdf");
        }

        $content = $this->render([$this->labelData($shipment, $order)]);
        $path = 'labels/'.preg_replace('/[^A-Za-z0-9_-]/', '', $awb).'.pdf';
        $disk->put($path, $content);
        Shipment::query()->whereKey($shipment->id)->update(['label_path' => $path, 'updated_at' => Carbon::now()]);

        return new ShippingLabelPdf($content, "label-{$awb}.pdf");
    }

    /**
     * HTML label sebelum dijadikan PDF (untuk test dan pratinjau).
     *
     * @param  non-empty-list<int>  $orderIds
     */
    public function html(array $orderIds): string
    {
        return $this->markup(array_map(fn (array $row): LabelData => $this->labelData($row[0], $row[1]), $this->prepare($orderIds)));
    }

    /**
     * @param  non-empty-list<int>  $orderIds
     * @return non-empty-list<array{0: Shipment, 1: ShippableOrder}>
     *
     * @throws LabelUnavailable
     */
    private function prepare(array $orderIds): array
    {
        $shipments = Shipment::query()->whereIn('order_id', $orderIds)->get()->keyBy('order_id');
        $ready = [];
        $refused = [];

        foreach ($orderIds as $orderId) {
            $order = $this->orders->find($orderId);
            $shipment = $shipments->get($orderId);
            if ($order === null || $shipment === null || $shipment->awb_number === null || ! ($order->readyToShip || $shipment->shipped_at !== null)) {
                $refused[] = $order->number ?? "#{$orderId}";

                continue;
            }
            $ready[] = [$shipment, $order];
        }

        if ($refused !== []) {
            throw new LabelUnavailable($refused);
        }
        if ($ready === []) {
            throw new LabelUnavailable(['(tidak ada pesanan)']);
        }

        return $ready;
    }

    private function labelData(Shipment $shipment, ShippableOrder $order): LabelData
    {
        $awb = (string) $shipment->awb_number;
        [$bars, $width] = $this->bars($awb);
        $shipper = [];
        foreach (['name', 'phone', 'address', 'city', 'zip'] as $key) {
            $value = $this->config->get("shipping.shipper.{$key}");
            $shipper[$key] = is_string($value) ? trim($value) : '';
        }
        $contents = $this->config->get('shipping.goods_description');

        return new LabelData(
            awbNumber: $awb,
            orderNumber: $order->number,
            serviceName: $shipment->service_name,
            destinationCode: $shipment->destination_code,
            recipientName: $order->recipientName,
            recipientPhone: $order->phone,
            recipientAddress: $order->addressLine,
            recipientArea: trim("{$order->district}, {$order->city} {$order->postalCode}", ', '),
            shipper: $shipper,
            contents: is_string($contents) && trim($contents) !== '' ? trim($contents) : 'Pakaian',
            itemQty: $order->itemQty,
            weight: number_format($shipment->weight_g / 1000, 1, ',', '.').' kg',
            insured: $order->insured,
            bars: $bars,
            barcodeWidth: $width,
            compact: mb_strlen($order->recipientName) > self::COMPACT_NAME
                || mb_strlen($order->addressLine) > self::COMPACT_ADDRESS
                || mb_strlen($shipper['address']) > self::COMPACT_ADDRESS,
        );
    }

    /** @return array{0: list<array{x: float, w: float}>, 1: float} batang hitam dan lebar total (mm) */
    private function bars(string $awb): array
    {
        $barcode = (new TypeCode128)->getBarcode($awb);
        $module = min(self::MODULE_MAX_MM, self::BARCODE_MAX_MM / max(1, $barcode->getWidth()));
        $x = 0.0;
        $bars = [];
        foreach ($barcode->getBars() as $bar) {
            $width = $bar->getWidth() * $module;
            if ($bar->isBar()) {
                $bars[] = ['x' => round($x, 3), 'w' => round($width, 3)];
            }
            $x += $width;
        }

        return [$bars, round($x, 3)];
    }

    /** @param non-empty-list<LabelData> $labels */
    private function markup(array $labels): string
    {
        return $this->view->make('shipping::label', ['labels' => $labels])->render();
    }

    /** @param non-empty-list<LabelData> $labels */
    private function render(array $labels): string
    {
        // Tanpa akses jaringan, PHP, atau JavaScript: isi label berasal dari input pembeli.
        $dompdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ]));
        $dompdf->setPaper('A6', 'portrait');
        $dompdf->loadHtml($this->markup($labels), 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function disk(): Filesystem
    {
        return $this->storage->disk((string) $this->config->get('shipping.labels.disk', 'local'));
    }
}
