<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sesi admin berakhir bila akunnya dinonaktifkan, kata sandi atau 2FA-nya diganti di tempat lain,
 * atau 30 menit tidak ada aktivitas (FSD §8, T9). Sesi pembeli di peramban yang sama tidak tersentuh.
 */
final class EndStaleAdminSession
{
    private const KEY = 'admin_session';

    private const IDLE_MINUTES = 30;

    public function __construct(private readonly Repository $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');
        $reason = $admin instanceof AdminUser ? $this->reasonToEnd($admin, $request->session()->get(self::KEY)) : null;

        if ($reason !== null) {
            Auth::guard('admin')->logoutCurrentDevice();
            $request->session()->forget(self::KEY);
            $request->session()->regenerate(true);

            // Halaman yang tidak butuh login (toko, link kata sandi) tetap dibuka.
            if (in_array('auth:admin', $request->route()?->gatherMiddleware() ?? [], true)) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Silakan masuk lagi.'], 401)
                    : to_route('login')->with('flash.success', $reason);
            }
        }

        $response = $next($request);

        // Dicatat setelah request, jadi login dan pemasangan 2FA di sesi ini langsung memakai nilai baru.
        $current = Auth::guard('admin')->user();
        if ($current instanceof AdminUser) {
            $request->session()->put(self::KEY, ['id' => $current->id, 'hash' => $this->fingerprint($current), 'seen_at' => now()->getTimestamp()]);
        } else {
            $request->session()->forget(self::KEY);
        }

        return $response;
    }

    private function reasonToEnd(AdminUser $admin, mixed $known): ?string
    {
        if (! $admin->is_active) {
            return 'Akun ini sudah dinonaktifkan.';
        }
        if (! is_array($known) || ($known['id'] ?? null) !== $admin->id) {
            return null;
        }
        if (! hash_equals((string) ($known['hash'] ?? ''), $this->fingerprint($admin))) {
            return 'Kata sandi atau 2FA akun ini baru diubah. Silakan masuk lagi.';
        }
        if (now()->getTimestamp() - (int) ($known['seen_at'] ?? 0) >= self::IDLE_MINUTES * 60) {
            return 'Sesi berakhir karena '.self::IDLE_MINUTES.' menit tidak ada aktivitas. Silakan masuk lagi.';
        }

        return null;
    }

    /** Sidik HMAC: hash kata sandi dan rahasia 2FA sendiri tidak disimpan di sesi. */
    private function fingerprint(AdminUser $admin): string
    {
        return hash_hmac('sha256', $admin->password.'|'.$admin->two_factor_secret, (string) $this->config->get('app.key'));
    }
}
