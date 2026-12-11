<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $payment_id
 * @property string $provider
 * @property string $event_id id invoice Xendit
 * @property string $status status di payload callback
 * @property bool $token_valid
 * @property array<string, mixed>|null $payload
 * @property string|null $result
 * @property Carbon|null $processed_at
 */
final class PaymentWebhookLog extends Model
{
    public const UPDATED_AT = null;

    /** Status invoice Xendit yang berarti sudah dibayar. */
    public const PAID_STATUSES = ['PAID', 'SETTLED'];

    protected $table = 'payment_webhook_logs';

    /** @var list<string> */
    protected $fillable = ['payment_id', 'provider', 'event_id', 'status', 'token_valid', 'ip', 'payload', 'result', 'processed_at'];

    public function reportsPaid(): bool
    {
        return in_array($this->status, self::PAID_STATUSES, true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['token_valid' => 'boolean', 'payload' => 'array', 'processed_at' => 'datetime'];
    }
}
