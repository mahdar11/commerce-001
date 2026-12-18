<?php

declare(strict_types=1);

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Notifications\ResetCustomerPassword;
use Modules\Customer\Infrastructure\Notifications\VerifyCustomerEmail;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(fn () => Notification::fake());

function verificationUrl(Customer $customer, ?string $email = null, int $minutes = 60): string
{
    return URL::temporarySignedRoute('customer.verification.verify', now()->addMinutes($minutes), [
        'customer' => $customer->ulid,
        'hash' => sha1($email ?? $customer->email),
    ]);
}

describe('email verification', function () {
    it('sends a queued verification email after registration', function () {
        $this->post('/register', [
            'name' => 'Siti', 'email' => 'siti@example.com', 'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123',
        ]);

        $customer = Customer::sole();
        expect($customer->hasVerifiedEmail())->toBeFalse()
            ->and(new VerifyCustomerEmail)->toBeInstanceOf(ShouldQueue::class);
        Notification::assertSentTo($customer, VerifyCustomerEmail::class, function (VerifyCustomerEmail $notification) use ($customer) {
            $mail = $notification->toMail($customer);

            // Link memakai ulid, bukan id angka, dan berlaku 24 jam.
            return str_contains((string) $mail->actionUrl, "/email/verify/{$customer->ulid}/")
                && str_contains((string) $mail->actionUrl, 'expires=')
                && $mail->subject === 'Verifikasi email Anda';
        });
    });

    it('verifies the email from a valid signed link', function () {
        $customer = Customer::factory()->unverified()->create();

        $this->actingAs($customer, 'web')
            ->get(verificationUrl($customer))
            ->assertRedirect('/account')
            ->assertSessionHas('flash.success', 'Email berhasil diverifikasi.');

        expect($customer->fresh()->hasVerifiedEmail())->toBeTrue();
    });

    it('refuses a tampered, expired, or someone else\'s link', function (Closure $url) {
        $customer = Customer::factory()->unverified()->create();
        $other = Customer::factory()->unverified()->create();

        $this->actingAs($customer, 'web')->get($url($customer, $other))->assertForbidden();

        expect($customer->fresh()->hasVerifiedEmail())->toBeFalse()
            ->and($other->fresh()->hasVerifiedEmail())->toBeFalse();
    })->with([
        'wrong hash' => [fn ($c, $o) => verificationUrl($c, email: 'lain@example.com')],
        'bad signature' => [fn ($c, $o) => verificationUrl($c).'x'],
        'expired' => [fn ($c, $o) => verificationUrl($c, minutes: -1)],
        'another customer' => [fn ($c, $o) => verificationUrl($o)],
    ]);

    it('asks a guest to log in before verifying', function () {
        $customer = Customer::factory()->unverified()->create();

        $this->get(verificationUrl($customer))->assertRedirect('/login');
    });

    it('resends the link, but not to an already verified customer', function () {
        $customer = Customer::factory()->unverified()->create();

        $this->actingAs($customer, 'web')->post('/email/verification-notification')
            ->assertRedirect()
            ->assertSessionHas('flash.success', 'Link verifikasi baru sudah dikirim.');
        Notification::assertSentToTimes($customer, VerifyCustomerEmail::class, 1);

        $verified = Customer::factory()->create();
        $this->actingAs($verified, 'web')->post('/email/verification-notification')->assertRedirect('/account');
        Notification::assertNotSentTo($verified, VerifyCustomerEmail::class);
    });

    it('shows the verification status on the account page', function () {
        $this->actingAs(Customer::factory()->unverified()->create(), 'web')
            ->get('/account')
            ->assertInertia(fn ($page) => $page->where('customer.email_verified', false));
    });
});

describe('password reset', function () {
    it('emails a reset link to a registered customer', function () {
        $customer = Customer::factory()->create(['email' => 'siti@example.com']);

        $this->post('/forgot-password', ['email' => 'SITI@example.com'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.success', 'Link atur ulang kata sandi sudah dikirim ke email Anda.');

        Notification::assertSentTo($customer, ResetCustomerPassword::class, function (ResetCustomerPassword $notification) use ($customer) {
            $mail = $notification->toMail($customer);

            return str_contains((string) $mail->actionUrl, '/reset-password/')
                && $mail->subject === 'Atur ulang kata sandi';
        });
        expect(new ResetCustomerPassword('t'))->toBeInstanceOf(ShouldQueue::class);
    });

    it('rejects an email that is not registered', function () {
        Customer::factory()->create(['email' => 'siti@example.com']);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors(['email' => 'Email ini belum terdaftar. Periksa kembali atau daftar akun baru.'])
            ->assertSessionMissing('flash.success');

        Notification::assertNothingSent();
    });

    it('rejects the email of a deleted account', function () {
        Customer::factory()->create(['email' => 'siti@example.com'])->delete();

        $this->post('/forgot-password', ['email' => 'siti@example.com'])
            ->assertSessionHasErrors(['email' => 'Email ini belum terdaftar. Periksa kembali atau daftar akun baru.']);

        Notification::assertNothingSent();
    });

    it('asks to wait when a link is requested again too soon', function () {
        Customer::factory()->create(['email' => 'siti@example.com']);

        $this->post('/forgot-password', ['email' => 'siti@example.com'])->assertSessionHasNoErrors();
        $this->post('/forgot-password', ['email' => 'siti@example.com'])
            ->assertSessionHasErrors(['email' => 'Link baru saja dikirim. Cek email Anda, atau tunggu 1 menit sebelum meminta lagi.'])
            ->assertSessionMissing('flash.success');

        Notification::assertSentTimes(ResetCustomerPassword::class, 1);
    });

    it('sets a new password with a valid token', function () {
        $customer = Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'lama-12345']);
        $this->post('/forgot-password', ['email' => 'siti@example.com']);

        $token = null;
        Notification::assertSentTo($customer, ResetCustomerPassword::class, function (ResetCustomerPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get("/reset-password/{$token}?email=siti@example.com")
            ->assertInertia(fn ($page) => $page->component('Customer/Auth/ResetPassword')->where('email', 'siti@example.com')->where('token', $token));

        $this->post('/reset-password', [
            'token' => $token, 'email' => 'siti@example.com', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
        ])->assertRedirect('/login')->assertSessionHas('flash.success', 'Kata sandi diperbarui. Silakan masuk.');

        expect(Hash::check('baru-12345', $customer->fresh()->password))->toBeTrue();

        // Token sekali pakai.
        $this->post('/reset-password', [
            'token' => $token, 'email' => 'siti@example.com', 'password' => 'lagi-12345', 'password_confirmation' => 'lagi-12345',
        ])->assertSessionHasErrors('email');
    });

    it('refuses a wrong token or a weak password', function (array $input, string $field) {
        $customer = Customer::factory()->create(['email' => 'siti@example.com', 'password' => 'lama-12345']);

        $this->post('/reset-password', [
            'token' => 'token-salah', 'email' => 'siti@example.com', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345', ...$input,
        ])->assertSessionHasErrors($field);

        expect(Hash::check('lama-12345', $customer->fresh()->password))->toBeTrue();
    })->with([
        'wrong token' => [[], 'email'],
        'weak password' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password'],
    ]);
});

it('has a Svelte file for every email page', function () {
    $base = dirname(__DIR__, 2).'/resources/js/pages';

    foreach (['Auth/VerifyEmail', 'Auth/ForgotPassword', 'Auth/ResetPassword'] as $page) {
        expect(file_exists("{$base}/{$page}.svelte"))->toBeTrue("Halaman {$page} belum ada.");
    }
});
