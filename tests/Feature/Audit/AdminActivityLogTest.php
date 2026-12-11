<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Audit\Infrastructure\Queries\ActivityLabels;
use Modules\Catalog\Infrastructure\Models\Product;
use Modules\Catalog\Infrastructure\Models\ProductVariant;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Inventory\Infrastructure\Models\InventoryStock;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    Carbon::setTestNow('2026-12-11 03:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function auditAdmin(AdminRole $role = AdminRole::SuperAdmin, array $attributes = []): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create($attributes);
}

function auditVariant(): ProductVariant
{
    $variant = ProductVariant::factory()->for(Product::factory()->create(['name' => 'Gamis Katun']))->create(['sku' => 'GMS-0001-HTM-M']);
    InventoryStock::create(['variant_id' => $variant->id, 'on_hand' => 4, 'reserved' => 0]);

    return $variant;
}

describe('what is recorded (FR-20: siapa mengubah apa, kapan)', function () {
    it('records who did which admin action on what, with the input, outcome and IP', function () {
        $variant = auditVariant();
        $staff = auditAdmin(AdminRole::WarehouseStaff);

        $this->actingAs($staff, 'admin')
            ->post("/admin/inventory/{$variant->id}/receive", ['qty' => 20, 'note' => 'Kiriman konveksi', '_token' => 'abc'])
            ->assertSessionHasNoErrors();

        $log = ActivityLog::sole();
        expect($log->only(['causer_type', 'causer_id', 'event', 'subject_type', 'subject_id', 'ip_address']))->toBe([
            'causer_type' => 'admin',
            'causer_id' => $staff->id,
            'event' => 'admin.inventory.receive',
            'subject_type' => 'variant',
            'subject_id' => (string) $variant->id,
            'ip_address' => '127.0.0.1',
        ])
            ->and($log->properties)->toEqual(['outcome' => 'success', 'status' => 302, 'input' => ['qty' => 20, 'note' => 'Kiriman konveksi']])
            ->and($log->created_at->toIso8601String())->toBe('2026-12-11T03:00:00+00:00');
    });

    it('records refused actions as rejected, with only the names of the invalid fields', function () {
        $variant = auditVariant();

        $this->actingAs(auditAdmin(AdminRole::WarehouseStaff), 'admin')
            ->post("/admin/inventory/{$variant->id}/receive", ['qty' => -5]);

        expect(ActivityLog::sole()->properties)->toMatchArray(['outcome' => 'rejected', 'errors' => ['qty']]);
    });

    it('records attempts without permission as denied', function () {
        $variant = auditVariant();
        $catalog = auditAdmin(AdminRole::CatalogAdmin);

        $this->actingAs($catalog, 'admin')->post("/admin/inventory/{$variant->id}/receive", ['qty' => 5])->assertForbidden();

        $log = ActivityLog::sole();
        expect($log->causer_id)->toBe($catalog->id)
            ->and($log->properties)->toMatchArray(['outcome' => 'denied', 'status' => 403]);
    });

    it('ignores page views and anything outside the admin panel', function () {
        $variant = auditVariant();
        $staff = auditAdmin(AdminRole::WarehouseStaff);

        $this->actingAs($staff, 'admin')->get("/admin/inventory/{$variant->id}")->assertOk();
        $this->post('/api/v1/cart/items', ['variant_id' => $variant->id, 'qty' => 1]);

        expect(ActivityLog::count())->toBe(0);
    });

    it('keeps the product code but hides passwords, tokens and 2FA codes', function () {
        $admin = auditAdmin(attributes: ['email' => 'rina@example.test']);

        $this->post('/admin/login', ['email' => 'rina@example.test', 'password' => 'salah-sekali']);
        $this->post('/admin/two-factor-challenge', ['code' => '123456', 'recovery_code' => 'abcd-efgh']);
        $this->actingAs($admin, 'admin')->post('/admin/products', ['code' => 'GMS-0009', 'name' => 'Gamis Baru', 'api_key' => 'x', 'client_secret' => 'y']);

        [$login, $challenge, $product] = ActivityLog::orderBy('id')->get()->all();
        expect($login->event)->toBe('login.store')
            ->and($login->causer_id)->toBeNull()
            ->and($login->properties['outcome'])->toBe('rejected')
            ->and($login->properties['input'])->toBe(['email' => 'rina@example.test', 'password' => '[disembunyikan]'])
            ->and($challenge->properties['input'])->toBe(['code' => '[disembunyikan]', 'recovery_code' => '[disembunyikan]'])
            ->and($product->properties['input'])->toMatchArray(['code' => 'GMS-0009', 'api_key' => '[disembunyikan]', 'client_secret' => '[disembunyikan]']);
    });

    it('stores uploads as file details and cuts very long text', function () {
        $product = Product::factory()->create();

        $this->actingAs(auditAdmin(), 'admin')->post("/admin/products/{$product->id}/images", [
            'image' => UploadedFile::fake()->image('gamis.jpg', 800, 1000)->size(120),
            'alt' => str_repeat('a', 900),
        ]);

        $input = ActivityLog::sole()->properties['input'];
        expect($input['image'])->toEqual(['file' => 'gamis.jpg', 'size_kb' => 120, 'mime' => 'image/jpeg'])
            ->and(mb_strlen($input['alt']))->toBe(501)
            ->and($input['alt'])->toEndWith('…');
    });

    it('has a readable name for every admin write route, so new features show up clearly', function () {
        $unnamed = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'admin') && array_diff($route->methods(), ['GET', 'HEAD']) !== [])
            ->map(fn ($route) => $route->getName() ?? $route->uri())
            ->reject(fn (string $event) => ActivityLabels::has($event))
            ->values()->all();

        expect($unnamed)->toBe([]);
    });

    it('knows who logged out', function () {
        $admin = auditAdmin();

        $this->actingAs($admin, 'admin')->post('/admin/logout');

        expect(ActivityLog::sole()->only(['event', 'causer_id']))->toBe(['event' => 'logout', 'causer_id' => $admin->id]);
    });
});

describe('the log cannot be rewritten (ERD: append-only, retensi 1 tahun)', function () {
    it('refuses updates and deletes of recent entries at the database', function () {
        Carbon::setTestNow(); // trigger memakai jam database, bukan jam test
        $this->actingAs(auditAdmin(), 'admin')->post('/admin/logout');
        $id = ActivityLog::sole()->id;

        expect(fn () => DB::table('activity_logs')->where('id', $id)->update(['event' => 'diubah']))->toThrow(QueryException::class)
            ->and(fn () => DB::table('activity_logs')->where('id', $id)->delete())->toThrow(QueryException::class);
    });

    it('prunes entries older than a year and keeps the rest', function () {
        $admin = auditAdmin();
        Carbon::setTestNow('2025-12-01 00:00:00');
        $this->actingAs($admin, 'admin')->post('/admin/logout');
        Carbon::setTestNow('2026-06-01 00:00:00');
        $this->actingAs($admin, 'admin')->post('/admin/logout');
        Carbon::setTestNow('2026-12-11 03:00:00');

        $this->artisan('audit:prune')->expectsOutputToContain('1 catatan audit lebih dari 365 hari dihapus.')->assertSuccessful();

        expect(ActivityLog::sole()->created_at->toDateString())->toBe('2026-06-01');
    });

    it('prunes every day', function () {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'audit:prune'));

        expect($event?->expression)->toBe('30 2 * * *');
    });
});

describe('audit log page (FSD §8: lihat audit log = Super Admin)', function () {
    it('is for super admins only', function (AdminRole $role, int $status) {
        $this->actingAs(auditAdmin($role), 'admin')->get('/admin/audit')->assertStatus($status);
    })->with([
        'super admin' => [AdminRole::SuperAdmin, 200],
        'order admin' => [AdminRole::OrderAdmin, 403],
        'catalog admin' => [AdminRole::CatalogAdmin, 403],
        'warehouse staff' => [AdminRole::WarehouseStaff, 403],
    ]);

    it('lists entries newest first with the admin name, a readable action and a link to the object', function () {
        $variant = auditVariant();
        $staff = auditAdmin(AdminRole::WarehouseStaff, ['name' => 'Budi Gudang']);
        $this->actingAs($staff, 'admin')->post("/admin/inventory/{$variant->id}/receive", ['qty' => 3]);
        Carbon::setTestNow('2026-12-11 04:00:00');
        $this->actingAs($staff, 'admin')->post('/admin/logout');

        $this->actingAs(auditAdmin(), 'admin')->get('/admin/audit')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Audit/Admin/Index')
                ->where('logs.data.0.label', 'Keluar')
                ->where('logs.data.1', fn ($row) => $row['actor'] === 'Budi Gudang'
                    && $row['label'] === 'Barang masuk'
                    && $row['area'] === 'Stok'
                    && $row['subject_url'] === "/admin/inventory/{$variant->id}"
                    && $row['outcome'] === 'success'
                    && $row['created_at'] === '2026-12-11T03:00:00+00:00'
                    && $row['properties']['input'] == ['qty' => 3])
                ->where('admins', fn ($admins) => collect($admins)->pluck('name')->contains('Budi Gudang')));
    });

    it('filters by admin, area, outcome and date (WIB)', function () {
        $variant = auditVariant();
        $budi = auditAdmin(AdminRole::WarehouseStaff, ['name' => 'Budi']);
        $rina = auditAdmin(AdminRole::CatalogAdmin, ['name' => 'Rina']);
        $this->actingAs($budi, 'admin')->post("/admin/inventory/{$variant->id}/receive", ['qty' => 3]);
        $this->actingAs($rina, 'admin')->post("/admin/inventory/{$variant->id}/receive", ['qty' => 3]);
        Carbon::setTestNow('2026-12-11 18:00:00'); // 12 Des 01.00 WIB
        $this->actingAs($budi, 'admin')->post('/admin/logout');

        $super = auditAdmin();
        $count = fn (string $query) => $this->actingAs($super, 'admin')->get("/admin/audit?{$query}")->inertiaProps('logs.total');

        expect($count("admin={$budi->id}"))->toBe(2)
            ->and($count('area=inventory'))->toBe(2)
            ->and($count('outcome=denied'))->toBe(1)
            ->and($count('from=2026-12-12&to=2026-12-12'))->toBe(1)
            ->and($count('from=2026-12-11&to=2026-12-11'))->toBe(2);
    });

    it('rejects filters it does not know', function () {
        $this->actingAs(auditAdmin(), 'admin')->get('/admin/audit?outcome=drop-table&from=kemarin')->assertSessionHasErrors(['outcome', 'from']);
    });
});
