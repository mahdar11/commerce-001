<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Customer\Infrastructure\Models\Customer;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun dalam masa tunggu hapus (NFR-10) tidak bisa dipakai: pembeli hanya bisa membatalkan atau
 * keluar, di perangkat mana pun. Panel admin di peramban yang sama tidak terpengaruh.
 */
final class HoldAccountPendingDeletion
{
    private const ALLOWED = ['admin', 'admin/*', 'account/deletion', 'account/deletion/cancel', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(...self::ALLOWED)) {
            return $next($request);
        }

        $customer = $request->user('web');
        if (! $customer instanceof Customer || $customer->deletion_scheduled_at === null) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Akun ini sedang menunggu dihapus.'], 403)
            : to_route('customer.account-deletion.pending');
    }
}
