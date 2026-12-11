<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Customer\Infrastructure\Models\Customer;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sesi pembeli berakhir bila kata sandinya diganti di perangkat lain atau lewat lupa kata sandi (T9).
 * Bukan AuthenticateSession bawaan Laravel, karena itu ikut mengeluarkan sesi admin di peramban yang sama.
 */
final class EndSessionsAfterPasswordChange
{
    private const KEY = 'customer_password_fingerprint';

    public function __construct(private readonly Repository $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        $customer = $request->user('web');
        $known = $request->session()->get(self::KEY);

        if ($customer instanceof Customer && is_array($known) && ($known['id'] ?? null) === $customer->id
            && ! hash_equals((string) ($known['hash'] ?? ''), $this->fingerprint($customer))) {
            // logoutCurrentDevice, bukan logout: "ingat saya" di perangkat yang baru masuk tetap berlaku.
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->forget(self::KEY);
            $request->session()->regenerate(true);

            return $request->expectsJson()
                ? response()->json(['message' => 'Silakan masuk lagi.'], 401)
                : to_route('customer.login')->with('flash.success', 'Kata sandi akun ini baru diubah. Silakan masuk lagi.');
        }

        $response = $next($request);

        // Dicatat setelah request, jadi login dan ganti kata sandi di sesi ini langsung memakai nilai baru.
        $current = Auth::guard('web')->user();
        if ($current instanceof Customer) {
            $request->session()->put(self::KEY, ['id' => $current->id, 'hash' => $this->fingerprint($current)]);
        } else {
            $request->session()->forget(self::KEY);
        }

        return $response;
    }

    /** Sidik HMAC: hash kata sandi sendiri tidak disimpan di sesi. */
    private function fingerprint(Customer $customer): string
    {
        return hash_hmac('sha256', $customer->password, (string) $this->config->get('app.key'));
    }
}
