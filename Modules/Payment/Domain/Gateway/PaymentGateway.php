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
}
