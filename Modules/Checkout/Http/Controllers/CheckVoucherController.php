<?php

declare(strict_types=1);

namespace Modules\Checkout\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Checkout\Application\CheckVoucher;
use Modules\Checkout\Http\Requests\CheckVoucherRequest;

final class CheckVoucherController
{
    public function __invoke(CheckVoucherRequest $request, CheckVoucher $check): JsonResponse
    {
        return response()->json(['data' => $check(
            (int) $request->user('web')?->getAuthIdentifier(),
            (string) $request->input('voucher_code'),
        )]);
    }
}
