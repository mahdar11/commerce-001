<?php

declare(strict_types=1);

namespace Modules\Payment\Infrastructure\Services;

use Illuminate\Support\Facades\DB;
use Modules\Payment\Infrastructure\Models\PaymentWebhookLog;

/** Penyimpanan callback pembayaran (ERD payment_webhook_logs). */
final class WebhookInbox
{
    /**
     * Menyimpan callback bertoken valid dan mengembalikan id-nya. Null bila (provider, event_id, status)
     * sudah selesai diproses; callback yang tersimpan tetapi belum selesai dikembalikan lagi, karena
     * job-nya bisa saja hilang dan kiriman ulang dari Xendit adalah kesempatan mengulangnya.
     *
     * @param  array<string, mixed>  $payload
     */
    public function accept(string $provider, string $eventId, string $status, ?string $ip, array $payload): ?int
    {
        // ON CONFLICT DO NOTHING pada indeks unik parsial: callback ganda tidak diproses ulang (AC-05).
        DB::table('payment_webhook_logs')->insertOrIgnore([
            'provider' => $provider,
            'event_id' => $eventId,
            'status' => $status,
            'token_valid' => true,
            'ip' => $ip,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        $id = DB::table('payment_webhook_logs')
            ->where(['provider' => $provider, 'event_id' => $eventId, 'status' => $status, 'token_valid' => true])
            ->whereNull('processed_at')
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /** AC-04: percobaan dengan token salah dicatat tanpa payload (isi dari pengirim tak dikenal tidak disimpan). */
    public function reject(string $provider, string $eventId, string $status, ?string $ip): void
    {
        PaymentWebhookLog::create([
            'provider' => $provider,
            'event_id' => $eventId !== '' ? $eventId : '-',
            'status' => $status !== '' ? $status : '-',
            'token_valid' => false,
            'ip' => $ip,
        ]);
    }
}
