<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Catalog\Domain\Contracts\CategoryMenu;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    config(['app.debug' => false]);

    Route::middleware('web')->group(function () {
        Route::get('/_uji/rusak', fn () => throw new RuntimeException('SQLSTATE rahasia'));
        Route::post('/_uji/rusak', fn () => throw new RuntimeException('SQLSTATE rahasia'));
        Route::get('/_uji/status/{status}', fn (int $status) => abort($status, 'pesan dalam bahasa mesin'));
    });
});

function errorPageAdmin(AdminRole $role): AdminUser
{
    test()->seed(AdminRbacSeeder::class);

    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

describe('in the store', function () {
    it('shows a 404 page with the shop menu around it', function (string $url) {
        $this->get($url)
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SharedKernel/Error')
                ->where('status', 404)
                ->where('title', 'Halaman tidak ditemukan')
                ->where('bare', false)
                ->where('links', [['label' => 'Ke beranda', 'href' => '/']])
                ->has('store.categories'));
    })->with(['unknown address' => ['/tidak/ada'], 'unknown product' => ['/p/tidak-ada'], 'unknown page' => ['/info/tidak-ada'], 'post-only address' => ['/logout']]);

    it('still knows the buyer who is signed in', function () {
        $this->actingAs(Customer::factory()->create(['name' => 'Siti']), 'web')->get('/tidak-ada')
            ->assertInertia(fn (Assert $page) => $page->where('auth.customer.name', 'Siti'));
    });

    it('answers a click inside the shop with a page, not a raw error window', function () {
        $version = app(HandleInertiaRequests::class)->version(request());

        $this->get('/p/tidak-ada', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version])
            ->assertNotFound()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'SharedKernel/Error');
    });

    it('offers a way back when the page was open too long', function (?string $referer, string $href) {
        $this->get('/_uji/status/419', $referer === null ? [] : ['Referer' => $referer])
            ->assertStatus(419)
            ->assertInertia(fn (Assert $page) => $page
                ->where('title', 'Halaman ini sudah terlalu lama terbuka')
                ->where('links.0', ['label' => 'Muat ulang', 'href' => $href]));
    })->with([
        'came from the shop' => [fn () => url('/checkout?x=1'), '/checkout?x=1'],
        'no referer' => [null, '/'],
        'came from elsewhere (T16)' => ['https://jahat.test/phishing', '/'],
        'look-alike host (T16)' => [fn () => url('/').'.jahat.test/phishing', '/'],
        'path that reads as a host (T16)' => [fn () => url('/').'//jahat.test', '/'],
    ]);

    it('explains rate limits and keeps the waiting time', function () {
        foreach (range(1, 10) as $_) {
            $this->post('/admin/password');
        }

        $response = $this->post('/admin/password')->assertTooManyRequests()
            ->assertInertia(fn (Assert $page) => $page->component('SharedKernel/Error')->where('title', 'Terlalu banyak percobaan'));
        expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);
    });
});

describe('in the admin panel', function () {
    it('sends people back to the dashboard', function () {
        $this->actingAs(errorPageAdmin(AdminRole::SuperAdmin), 'admin')->get('/admin/tidak-ada')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SharedKernel/Error')
                ->where('bare', true)
                ->where('links', [['label' => 'Ke dasbor', 'href' => '/admin']]));
    });

    it('covers records that do not exist', function () {
        $this->actingAs(errorPageAdmin(AdminRole::SuperAdmin), 'admin')->get('/admin/users/999999/edit')
            ->assertNotFound()->assertInertia(fn (Assert $page) => $page->component('SharedKernel/Error'));
    });

    it('says when a menu is not for this role', function () {
        $this->actingAs(errorPageAdmin(AdminRole::WarehouseStaff), 'admin')->get('/admin/vouchers')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->where('title', 'Anda tidak punya izin'));
    });
});

describe('when something breaks', function () {
    it('shows a calm page that leaks nothing and does not touch the database (T12)', function (string $method) {
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $response = $this->call($method, '/_uji/rusak');

        $response->assertStatus(500)->assertDontSee('rahasia')->assertInertia(fn (Assert $page) => $page
            ->component('SharedKernel/Error')
            ->where('status', 500)
            ->where('bare', true)
            ->missing('store')
            ->missing('auth'));
        expect($queries)->toBe(0);
    })->with(['GET', 'POST']);

    it('never shows the internal message of an error', function (int $status) {
        $this->get("/_uji/status/{$status}")->assertStatus($status)->assertDontSee('bahasa mesin');
    })->with([403, 404, 419, 429, 500, 503]);

    it('keeps the debug page for developers', function () {
        config(['app.debug' => true]);

        $this->get('/_uji/rusak')->assertStatus(500)->assertSee('SQLSTATE rahasia');
    });

    it('still has a plain page when even the error page cannot be built', function () {
        $this->mock(CategoryMenu::class)->shouldReceive('tree')->andThrow(new RuntimeException('menu rusak'));

        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertDontSee('menu rusak')->assertDontSee('<script', false);
    });

    it('has a plain page for maintenance', function () {
        $this->get('/_uji/status/503')->assertStatus(503)->assertSee('Toko sedang diperbarui')->assertDontSee('<script', false);
    });

    it('answers API calls with JSON as before', function () {
        $this->getJson('/api/v1/tidak-ada')->assertNotFound()->assertHeader('Content-Type', 'application/json');
        $this->getJson('/_uji/rusak')->assertStatus(500)->assertExactJson(['message' => 'Server Error']);
        $this->get('/api/v1/tidak-ada')->assertNotFound()->assertDontSee('data-page', false);
    });
});
