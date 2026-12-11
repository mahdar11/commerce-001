<?php

declare(strict_types=1);

use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

const JUNK_FIELDS = [
    'name', 'title', 'email', 'password', 'search', 'q', 'code', 'type', 'value', 'label', 'slug', 'body', 'reason', 'note', 'awb_number',
    'phone', 'link_url', 'meta_title', 'role', 'gender', 'status', 'price', 'qty', 'weight_g', 'sort_order', 'ids', 'order_ids', 'orders', 'from', 'to',
    'store_name', 'city', 'store_url', 'current_password', 'token', 'description', 'columns', 'rows', 'hex_color', 'kind', 'image', 'images', 'parent_id',
    'starts_at', 'ends_at', 'category_ids', 'variant_id', 'address_id', 'voucher_code', 'notes', 'shipping_service', 'page', 'sort', 'min_price', 'customer',
];

/** Laporan keamanan 2026-12-12, S7: input rusak ditolak, tidak menjadi error server. */
function malformedInputAdmin(): AdminUser
{
    test()->seed(AdminRbacSeeder::class);

    return AdminUser::factory()->withRole(AdminRole::SuperAdmin)->withTwoFactorConfirmed()->create();
}

/** @return list<IlluminateRoute> */
function routesOf(Closure $filter): array
{
    return array_values(array_filter(iterator_to_array(Route::getRoutes()), $filter));
}

it('refuses text that is not valid UTF-8 or holds a null byte', function (string $url) {
    $this->get($url)->assertBadRequest();
})->with([
    'invalid UTF-8' => ['/api/v1/locations?q=abc%ff'],
    'null byte' => ['/api/v1/locations?q=ab%00c'],
    'nested' => ['/search?size[]=%ff'],
    'in a name' => ['/search?%ff=1'],
]);

it('refuses a null byte in a form or JSON body', function () {
    $this->post('/login', ['email' => "a\0b@example.test", 'password' => 'x'])->assertBadRequest();
    $this->postJson('/login', ['email' => 'a@example.test', 'password' => ['x' => "\0y"]])->assertBadRequest();
});

it('still accepts emoji, quotes and Arabic script', function () {
    $this->get('/search?q='.rawurlencode("👗 O'Brien عباية"))->assertOk();
});

it('answers 4xx for an id that cannot exist, on every route', function (string $junk) {
    $admin = malformedInputAdmin();
    $customer = Customer::factory()->create();
    $failures = [];

    foreach (routesOf(fn (IlluminateRoute $route) => str_contains($route->uri(), '{') && ! str_contains($route->uri(), 'fallback')) as $route) {
        if (! str_starts_with($route->getActionName(), 'Modules\\')) {
            continue;
        }
        $isAdmin = str_starts_with($route->uri(), 'admin');
        $path = '/'.preg_replace('/\{[^}]+\}/', rawurlencode($junk), $route->uri());
        $method = $route->methods()[0];
        $response = $this->actingAs($isAdmin ? $admin : $customer, $isAdmin ? 'admin' : 'web')->withSession([])->json($method, $path);
        if ($response->status() >= 500) {
            $failures[] = "{$method} {$path} → {$response->status()}";
        }
    }

    expect($failures)->toBe([]);
})->with(['99999999999999999999', 'abc', '-1', '0', '1e5']);

it('answers 4xx when a field holds a list or an object instead of text', function (mixed $junk) {
    $admin = malformedInputAdmin();
    $failures = [];

    foreach (routesOf(fn (IlluminateRoute $route) => str_starts_with($route->getActionName(), 'Modules\\') && ! str_contains($route->uri(), '{')) as $route) {
        $isAdmin = str_starts_with($route->uri(), 'admin');
        $method = $route->methods()[0];
        $customer = Customer::factory()->create();
        if ($isAdmin) {
            $this->actingAs($admin, 'admin');
        } else {
            $this->actingAs($customer, 'web');
        }
        $input = array_fill_keys(JUNK_FIELDS, $junk);
        $uri = '/'.ltrim($route->uri(), '/');
        $response = $method === 'GET' ? $this->getJson($uri.'?'.http_build_query($input)) : $this->json($method, $uri, $input, ['Idempotency-Key' => 'kunci-rusak-0001']);
        if ($response->status() >= 500) {
            $failures[] = "{$method} {$uri} → ".($response->exception?->getMessage() ?? $response->status());
        }
    }

    expect($failures)->toBe([]);
})->with(['list' => [['a']], 'nested' => [[['a' => ['b']]]], 'object' => [['a' => 1]]]);

it('answers 4xx for the same junk when a guest signs in or registers', function (string $url) {
    foreach ([[], ['a'], ['a' => 1]] as $junk) {
        $response = $this->postJson($url, ['name' => $junk, 'email' => $junk, 'phone' => $junk, 'password' => $junk, 'password_confirmation' => $junk, 'token' => $junk, 'code' => $junk]);
        expect($response->status())->toBeLessThan(500);
    }
})->with(['/login', '/register', '/forgot-password', '/reset-password', '/admin/login', '/admin/password']);

it('answers 4xx when a page is opened with a list as its query', function (string $url) {
    expect($this->get($url)->status())->toBeLessThan(500);
})->with(['/reset-password/token?email[]=a', '/admin/password/token?email[]=a']);
