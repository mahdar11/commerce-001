<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string|null $method
 * @property string $external_id id invoice di Xendit
 * @property string $invoice_url
 * @property int $amount
 * @property string $status pending, paid, expired, failed
 * @property Carbon|null $paid_at
 * @property Carbon $expires_at
 */
final class Payment extends Model
{
    protected $table = 'payments';

    /** @var list<string> */
    protected $fillable = ['order_id', 'provider', 'external_id', 'invoice_url', 'amount', 'status', 'expires_at', 'raw_response'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'order_id' => 'integer', 'paid_at' => 'datetime', 'expires_at' => 'datetime', 'raw_response' => 'array'];
    }
}
