<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Promotion\Infrastructure\Models\Voucher;

/** Voucher aktif bernilai tetap Rp20.000, kecuali diubah. */
function voucher(array $attributes = []): Voucher
{
    return Voucher::factory()->create(['code' => 'HEMAT20', ...$attributes]);
}

/** Cek voucher di halaman checkout. */
function tryVoucher(Customer $customer, string $code = 'HEMAT20'): TestResponse
{
    return test()->actingAs($customer, 'web')->postJson('/api/v1/checkout/voucher', ['voucher_code' => $code]);
}
