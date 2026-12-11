<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Modules\Customer\Domain\Exceptions\GoogleSignInRejected;
use Modules\Customer\Infrastructure\Google\GoogleProfile;
use Modules\Customer\Infrastructure\Google\GoogleSignIn;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * Login Google (OAuth 2.0 authorization code). Socialite menyimpan parameter `state` di sesi dan
 * mencocokkannya di callback, jadi callback palsu dari situs lain ditolak (CSRF login).
 */
final class GoogleLoginController
{
    public function __construct(private readonly GoogleSignIn $google) {}

    public function redirect(): SymfonyRedirect
    {
        abort_unless($this->google->enabled(), 404);

        // select_account: pembeli dengan beberapa akun Google bisa memilih, bukan langsung memakai yang aktif.
        /** @var AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->google->enabled(), 404);

        if ($request->filled('error')) {
            return $this->failed('Login Google dibatalkan.');
        }

        try {
            $profile = GoogleProfile::fromSocialite(Socialite::driver('google')->user());
            $customer = $this->google->resolve($profile);
        } catch (InvalidStateException) {
            return $this->failed('Sesi login Google kedaluwarsa. Coba lagi.');
        } catch (GoogleSignInRejected $e) {
            return $this->failed($e->getMessage());
        } catch (GuzzleException $e) {
            report($e);

            return $this->failed('Login Google sedang bermasalah. Coba lagi atau masuk dengan email.');
        }

        Auth::guard('web')->login($customer);
        $request->session()->regenerate();

        return redirect()->intended(route('customer.account'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('customer.login')->withErrors(['google' => $message]);
    }
}
