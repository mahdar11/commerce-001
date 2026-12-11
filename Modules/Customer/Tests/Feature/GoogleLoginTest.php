<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Modules\Customer\Domain\Enums\CustomerGroupCode;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Customer\Infrastructure\Models\CustomerGroup;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['services.google' => ['client_id' => 'client-id.apps.googleusercontent.com', 'client_secret' => 'rahasia-klien', 'redirect' => '/auth/google/callback']]);
});

/** @param array<string, mixed> $claims */
function googleProfile(array $claims = []): GoogleUser
{
    $raw = ['sub' => '109876543210', 'email' => 'siti@gmail.com', 'email_verified' => true, 'name' => 'Siti Aminah', ...$claims];

    return (new GoogleUser)->setRaw($raw)->map(['id' => $raw['sub'], 'name' => $raw['name'], 'email' => $raw['email']]);
}

function googleCallback(?GoogleUser $user = null): TestResponse
{
    Socialite::fake('google', $user ?? googleProfile());

    return test()->get('/auth/google/callback?state=abc&code=kode');
}

describe('starting Google login', function () {
    it('sends the buyer to Google', function () {
        Socialite::fake('google');

        $this->get('/auth/google')->assertRedirect('https://socialite.fake/google/authorize');
    });

    it('shows the Google button only when the app has Google credentials', function () {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('google_login', true));
        $this->get('/register')->assertInertia(fn (Assert $page) => $page->where('google_login', true));

        config(['services.google.client_secret' => '']);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('google_login', false));
        $this->get('/auth/google')->assertNotFound();
        $this->get('/auth/google/callback?code=x')->assertNotFound();
    });

    it('is only for guests', function () {
        Socialite::fake('google', googleProfile());

        $location = $this->actingAs(Customer::factory()->create(), 'web')->get('/auth/google')->assertRedirect()->headers->get('Location');
        expect($location)->not->toContain('socialite.fake');

        $this->get('/auth/google/callback?state=abc&code=kode')->assertRedirect();
        expect(Customer::where('email', 'siti@gmail.com')->exists())->toBeFalse();
    });
});

describe('Google callback (FR-01)', function () {
    it('creates a verified retail account for a new Google user and logs in', function () {
        googleCallback()->assertRedirect(route('customer.account'));

        $customer = Customer::where('email', 'siti@gmail.com')->sole();
        expect(Auth::guard('web')->id())->toBe($customer->id)
            ->and($customer->google_id)->toBe('109876543210')
            ->and($customer->name)->toBe('Siti Aminah')
            ->and($customer->email_verified_at)->not->toBeNull()
            ->and($customer->customer_group_id)->toBe(CustomerGroup::idFor(CustomerGroupCode::Retail))
            ->and(strlen($customer->password))->toBeGreaterThan(20);
    });

    it('logs in the account already linked to this Google user, even if the Gmail address changed', function () {
        $customer = Customer::factory()->create(['email' => 'lama@example.test']);
        $customer->forceFill(['google_id' => '109876543210'])->save();

        googleCallback(googleProfile(['email' => 'baru@gmail.com']))->assertRedirect(route('customer.account'));

        expect(Auth::guard('web')->id())->toBe($customer->id)
            ->and($customer->refresh()->email)->toBe('lama@example.test')
            ->and(Customer::count())->toBe(1);
    });

    it('links Google to a verified account with the same email and keeps its password', function () {
        $customer = Customer::factory()->create(['email' => 'Siti@Gmail.com', 'password' => 'rahasia-123']);

        googleCallback()->assertRedirect(route('customer.account'));

        $customer->refresh();
        expect(Auth::guard('web')->id())->toBe($customer->id)
            ->and($customer->google_id)->toBe('109876543210')
            ->and(Hash::check('rahasia-123', $customer->password))->toBeTrue();
    });

    it('takes an unverified account back from whoever registered the email first', function () {
        // Pembajakan pra-akun: penyerang mendaftar dengan email korban dan menunggu korban masuk lewat Google.
        $squatted = Customer::factory()->unverified()->create(['email' => 'siti@gmail.com', 'password' => 'sandi-penyerang', 'phone' => '0899']);
        $squatted->forceFill(['remember_token' => 'token-penyerang'])->save();

        googleCallback()->assertRedirect(route('customer.account'));

        $squatted->refresh();
        expect(Auth::guard('web')->id())->toBe($squatted->id)
            ->and($squatted->email_verified_at)->not->toBeNull()
            ->and(Hash::check('sandi-penyerang', $squatted->password))->toBeFalse()
            ->and($squatted->remember_token)->not->toBe('token-penyerang');
    });

    it('refuses an email Google has not verified', function () {
        googleCallback(googleProfile(['email_verified' => false]))
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['google' => 'Email akun Google ini belum terverifikasi. Gunakan akun lain atau masuk dengan email.']);

        expect(Customer::count())->toBe(0)->and(Auth::guard('web')->check())->toBeFalse();
    });

    it('refuses to move an account to a second Google user', function () {
        $customer = Customer::factory()->create(['email' => 'siti@gmail.com']);
        $customer->forceFill(['google_id' => '111111111111'])->save();

        googleCallback()->assertRedirect('/login')
            ->assertSessionHasErrors(['google' => 'Email ini sudah terhubung dengan akun Google lain. Masuk dengan email dan kata sandi.']);

        expect($customer->refresh()->google_id)->toBe('111111111111')->and(Auth::guard('web')->check())->toBeFalse();
    });

    it('does not bring back a deleted account', function () {
        $customer = Customer::factory()->create(['email' => 'siti@gmail.com']);
        $customer->delete();

        googleCallback()->assertRedirect('/login')->assertSessionHasErrors(['google' => 'Akun ini sudah tidak aktif. Hubungi kami bila ini keliru.']);

        expect(Customer::withTrashed()->count())->toBe(1)->and(Auth::guard('web')->check())->toBeFalse();
    });

    it('returns to the page the buyer came from', function () {
        $this->withSession(['url.intended' => url('/p/gamis-katun')]);

        googleCallback()->assertRedirect(url('/p/gamis-katun'));
    });

    it('moves the guest cart into the account like a normal login (AC-15)', function () {
        $variant = sellableVariant(available: 20);
        $token = (string) $this->withCredentials()
            ->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 2])
            ->assertSuccessful()
            ->getCookie('cart_token')?->getValue();

        Socialite::fake('google', googleProfile());
        $this->withCookie('cart_token', $token)->get('/auth/google/callback?state=abc&code=kode')
            ->assertRedirect(route('customer.account'))
            ->assertCookieExpired('cart_token');

        $this->getJson('/api/v1/cart')->assertJsonPath('items.0.variant_id', $variant->id)->assertJsonPath('items.0.qty', 2);
    });

    it('explains a cancelled or expired attempt', function (Closure $user, string $message) {
        Socialite::fake('google', $user);

        $this->get('/auth/google/callback?state=abc&code=kode')->assertRedirect('/login')->assertSessionHasErrors(['google' => $message]);
        expect(Auth::guard('web')->check())->toBeFalse();
    })->with([
        'state mismatch' => [fn () => throw new InvalidStateException, 'Sesi login Google kedaluwarsa. Coba lagi.'],
        'google unreachable' => [fn () => throw new ConnectException('timeout', new PsrRequest('POST', 'https://oauth2.googleapis.com/token')), 'Login Google sedang bermasalah. Coba lagi atau masuk dengan email.'],
    ]);

    it('explains when the buyer cancels on the Google screen', function () {
        Socialite::fake('google', googleProfile());

        $this->get('/auth/google/callback?error=access_denied&state=abc')
            ->assertRedirect('/login')->assertSessionHasErrors(['google' => 'Login Google dibatalkan.']);
        expect(Customer::count())->toBe(0);
    });

    it('limits callback attempts', function () {
        Socialite::fake('google', googleProfile(['email_verified' => false]));

        foreach (range(1, 10) as $_) {
            $this->get('/auth/google/callback?state=abc&code=kode');
        }

        $this->get('/auth/google/callback?state=abc&code=kode')->assertStatus(429);
    });
});
