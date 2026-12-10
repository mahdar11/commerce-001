<?php

declare(strict_types=1);

namespace Modules\Payment\Domain\Gateway;

use Modules\Payment\Domain\Contracts\Exceptions\PaymentUnavailable;

/** Port ke penyedia pembayaran; implementasi pertama Xendit Invoice API (FSD §5). */
interface PaymentGateway
{
    /**
     * @throws PaymentUnavailable
     */
    public function createInvoice(InvoiceRequest $request): GatewayInvoice;

    /**
     * Status terbaru dari penyedia; dipakai mengonfirmasi callback sebelum mengubah order.
     *
     * @throws PaymentUnavailable
     */
    public function findInvoice(string $id): GatewayInvoice;

    /**
     * Mematikan link bayar. Invoice yang sudah dibayar/kedaluwarsa dianggap selesai.
     *
     * @throws PaymentUnavailable bila penyedia tidak bisa dihubungi (perlu dicoba lagi)
     */
    public function expireInvoice(string $id): void;
}
