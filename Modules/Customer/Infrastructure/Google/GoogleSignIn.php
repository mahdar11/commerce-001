<?php

declare(strict_types=1);

namespace Modules\Customer\Infrastructure\Google;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Customer\Domain\Exceptions\GoogleSignInRejected;
use Modules\Customer\Infrastructure\Models\Customer;

/**
 * Akun pembeli untuk profil Google (FR-01). Urutan pencocokan:
 *  1. google_id (sub) yang sudah tertaut, walau email Gmail-nya berubah;
 *  2. email yang sama: ditautkan. Bila email akun itu belum terverifikasi, kata sandi dan remember
 *     token diganti, karena siapa pun bisa mendaftar dengan email orang lain lalu menunggu pemiliknya
 *     masuk lewat Google (pembajakan pra-akun);
 *  3. akun baru (retail, email terverifikasi, kata sandi acak; bisa diatur lewat lupa kata sandi).
 * Hanya email yang diverifikasi Google yang diterima. Akun terhapus tidak dihidupkan lagi.
 */
final class GoogleSignIn
{
    private const NAME_MAX = 120;

    public function __construct(private readonly Repository $config) {}

    public function enabled(): bool
    {
        $id = $this->config->get('services.google.client_id');
        $secret = $this->config->get('services.google.client_secret');

        return is_string($id) && trim($id) !== '' && is_string($secret) && trim($secret) !== '';
    }

    /** @throws GoogleSignInRejected */
    public function resolve(GoogleProfile $profile): Customer
    {
        if (! $profile->emailVerified || $profile->subject === '' || ! filter_var($profile->email, FILTER_VALIDATE_EMAIL)) {
            throw GoogleSignInRejected::unverifiedEmail();
        }

        try {
            return $this->match($profile);
        } catch (UniqueConstraintViolationException) {
            // Dua callback bersamaan untuk orang yang sama: yang kalah membaca akun yang baru dibuat.
            return $this->match($profile);
        }
    }

    private function match(GoogleProfile $profile): Customer
    {
        return DB::transaction(function () use ($profile): Customer {
            $linked = Customer::withTrashed()->where('google_id', $profile->subject)->lockForUpdate()->first();
            if ($linked !== null) {
                return $this->active($linked);
            }

            // email bertipe citext: cocok tanpa membedakan huruf besar.
            $existing = Customer::withTrashed()->where('email', $profile->email)->lockForUpdate()->first();
            if ($existing !== null) {
                return $this->link($this->active($existing), $profile);
            }

            return $this->create($profile);
        });
    }

    private function active(Customer $customer): Customer
    {
        if ($customer->trashed()) {
            throw GoogleSignInRejected::inactiveAccount();
        }

        return $customer;
    }

    private function link(Customer $customer, GoogleProfile $profile): Customer
    {
        if ($customer->google_id !== null) {
            throw GoogleSignInRejected::linkedToAnotherGoogleAccount();
        }

        $customer->forceFill(['google_id' => $profile->subject]);
        if ($customer->email_verified_at === null) {
            $customer->forceFill([
                'email_verified_at' => now(),
                'password' => Str::password(64),
                'remember_token' => Str::random(60),
            ]);
        }
        $customer->save();

        return $customer;
    }

    private function create(GoogleProfile $profile): Customer
    {
        $name = $profile->name !== '' ? $profile->name : Str::before($profile->email, '@');
        $customer = new Customer([
            'name' => mb_substr($name, 0, self::NAME_MAX),
            'email' => $profile->email,
            'password' => Str::password(64),
        ]);
        $customer->forceFill(['google_id' => $profile->subject, 'email_verified_at' => now()]);
        $customer->save();

        return $customer;
    }
}
