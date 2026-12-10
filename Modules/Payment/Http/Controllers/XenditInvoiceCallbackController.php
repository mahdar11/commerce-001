<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Payment\Infrastructure\Jobs\ProcessXenditInvoiceCallback;
use Modules\Payment\Infrastructure\Services\WebhookInbox;
use Psr\Log\LoggerInterface;

/**
 * Callback invoice Xendit (FSD §5). Hanya memverifikasi token, menyimpan, dan mengantrekan proses;
 * order tidak diubah di request ini dan tidak pernah dari isi callback saja (dikonfirmasi ke Xendit).
 */
final class XenditInvoiceCallbackController
{
    public function __invoke(Request $request, Config $config, WebhookInbox $inbox, LoggerInterface $log): JsonResponse
    {
        $id = $request->input('id');
        $status = $request->input('status');
        $eventId = is_string($id) ? mb_substr($id, 0, 64) : '';
        $eventStatus = is_string($status) ? mb_substr(strtoupper($status), 0, 32) : '';

        if (! $this->tokenValid($request, $config)) {
            $inbox->reject('xendit', $eventId, $eventStatus, $request->ip());
            $log->warning('Callback Xendit dengan token salah', ['ip' => $request->ip(), 'event_id' => $eventId]);

            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($eventId === '' || $eventStatus === '' || ! is_string($request->input('external_id'))) {
            return response()->json(['message' => 'Payload invoice tidak lengkap.'], 400);
        }

        $logId = $inbox->accept('xendit', $eventId, $eventStatus, $request->ip(), $request->all());

        if ($logId === null) {
            return response()->json(['status' => 'duplicate']);
        }

        ProcessXenditInvoiceCallback::dispatch($logId);

        return response()->json(['status' => 'accepted']);
    }

    private function tokenValid(Request $request, Config $config): bool
    {
        $expected = $config->get('services.xendit.callback_token');
        $given = $request->header('x-callback-token');

        return is_string($expected) && $expected !== '' && is_string($given) && hash_equals($expected, $given);
    }
}
