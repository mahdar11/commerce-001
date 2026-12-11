<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Modules\Audit\Infrastructure\Models\ActivityLog;
use Modules\Catalog\Infrastructure\Models\Category;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;
use Modules\Promotion\Infrastructure\Models\Voucher;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    // 12 Desember 2026 pukul 10.00 WIB.
    Carbon::setTestNow('2026-12-12T03:00:00Z');
});

afterEach(fn () => Carbon::setTestNow());

function voucherAdmin(AdminRole $role = AdminRole::SuperAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** @param array<string, mixed> $override */
function voucherInput(array $override = []): array
{
    return [
        'code' => 'LEBARAN27', 'type' => 'percent', 'value' => '10', 'max_discount' => '25000', 'min_subtotal' => '100000',
        'quota' => '50', 'per_customer_limit' => '1', 'starts_at' => '', 'ends_at' => '', 'category_ids' => [],
        'for_resellers' => false, 'is_active' => true, ...$override,
    ];
}

describe('managing vouchers (FR-14)', function () {
    it('is for the super admin only (AC-09)', function (AdminRole $role, int $status) {
        $this->actingAs(voucherAdmin($role), 'admin')->get('/admin/vouchers')->assertStatus($status);
        $this->actingAs(voucherAdmin($role), 'admin')->post('/admin/vouchers', voucherInput())->assertStatus($status === 200 ? 302 : $status);
    })->with([
        'super admin' => [AdminRole::SuperAdmin, 200],
        'catalog admin' => [AdminRole::CatalogAdmin, 403],
        'order admin' => [AdminRole::OrderAdmin, 403],
        'warehouse' => [AdminRole::WarehouseStaff, 403],
    ]);

    it('creates a voucher, code in capitals and schedule in WIB', function () {
        $category = Category::factory()->create();

        $this->actingAs(voucherAdmin(), 'admin')
            ->post('/admin/vouchers', voucherInput([
                'code' => ' lebaran27 ', 'starts_at' => '2026-12-20T08:00', 'ends_at' => '2026-12-31T23:59', 'category_ids' => [$category->id],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/vouchers')
            ->assertSessionHas('flash.success', 'Voucher LEBARAN27 disimpan.');

        $voucher = Voucher::sole();
        expect($voucher->only(['code', 'value', 'max_discount', 'min_subtotal', 'quota', 'per_customer_limit', 'used_count', 'for_resellers', 'is_active']))->toBe([
            'code' => 'LEBARAN27', 'value' => 10, 'max_discount' => 25_000, 'min_subtotal' => 100_000, 'quota' => 50,
            'per_customer_limit' => 1, 'used_count' => 0, 'for_resellers' => false, 'is_active' => true,
        ])
            ->and($voucher->starts_at?->toIso8601ZuluString())->toBe('2026-12-20T01:00:00Z')
            ->and($voucher->ends_at?->toIso8601ZuluString())->toBe('2026-12-31T16:59:00Z')
            ->and($voucher->categoryIds())->toBe([$category->id]);
    });

    it('leaves optional limits open', function () {
        $this->actingAs(voucherAdmin(), 'admin')
            ->post('/admin/vouchers', voucherInput(['type' => 'fixed', 'value' => '20000', 'max_discount' => '999', 'min_subtotal' => '', 'quota' => '', 'per_customer_limit' => '']))
            ->assertSessionHasNoErrors();

        // Potongan nominal tidak memakai batas potongan.
        expect(Voucher::sole()->only(['max_discount', 'min_subtotal', 'quota', 'per_customer_limit']))
            ->toBe(['max_discount' => null, 'min_subtotal' => 0, 'quota' => null, 'per_customer_limit' => null]);
    });

    it('validates the form', function (array $input, string $field) {
        voucher(['code' => 'SUDAHADA']);

        $this->actingAs(voucherAdmin(), 'admin')->post('/admin/vouchers', voucherInput($input))->assertSessionHasErrors($field);
        expect(Voucher::count())->toBe(1);
    })->with([
        'no code' => [['code' => ''], 'code'],
        'code too short' => [['code' => 'AB'], 'code'],
        'spaces in code' => [['code' => 'DISKON 10'], 'code'],
        'code taken, other case' => [['code' => 'sudahada'], 'code'],
        'unknown type' => [['type' => 'gratis'], 'type'],
        'no value' => [['value' => ''], 'value'],
        'zero value' => [['value' => '0'], 'value'],
        'above 100 percent' => [['value' => '101'], 'value'],
        'negative cap' => [['max_discount' => '-1'], 'max_discount'],
        'negative minimum' => [['min_subtotal' => '-1'], 'min_subtotal'],
        'zero quota' => [['quota' => '0'], 'quota'],
        'zero per customer' => [['per_customer_limit' => '0'], 'per_customer_limit'],
        'ends before it starts' => [['starts_at' => '2026-12-20T08:00', 'ends_at' => '2026-12-20T08:00'], 'ends_at'],
        'unknown category' => [['category_ids' => [999_999]], 'category_ids'],
    ]);

    it('lists vouchers with how often they were used and their status', function () {
        voucher(['code' => 'AKTIF', 'quota' => 10, 'used_count' => 3]);
        voucher(['code' => 'HABIS', 'quota' => 2, 'used_count' => 2]);
        voucher(['code' => 'NANTI', 'starts_at' => '2026-12-13 00:00:00']);
        voucher(['code' => 'LEWAT', 'ends_at' => '2026-12-12 03:00:00']);
        voucher(['code' => 'MATI', 'is_active' => false]);

        $this->actingAs(voucherAdmin(), 'admin')->get('/admin/vouchers')->assertInertia(fn ($page) => $page
            ->component('Promotion/Admin/Vouchers/Index')
            ->has('vouchers', 5)
            ->where('vouchers.4.code', 'AKTIF')
            ->where('vouchers.4.used_count', 3)
            ->where('vouchers.4.quota', 10)
            ->where('vouchers', fn ($rows) => collect($rows)->pluck('status')->all() === ['off', 'ended', 'scheduled', 'exhausted', 'live']));
    });

    it('opens a voucher for editing with the schedule in WIB', function () {
        $voucher = voucher(['ends_at' => '2026-12-31 16:59:00']);
        $category = Category::factory()->create(['name' => 'Mukena']);
        $voucher->syncCategories([$category->id]);

        $this->actingAs(voucherAdmin(), 'admin')->get("/admin/vouchers/{$voucher->id}/edit")->assertInertia(fn ($page) => $page
            ->component('Promotion/Admin/Vouchers/Edit')
            ->where('voucher.code', 'HEMAT20')
            ->where('voucher.ends_at', '2026-12-31T23:59')
            ->where('voucher.category_ids', [$category->id])
            ->where('categories', fn ($options) => collect($options)->contains(fn ($o) => $o['id'] === $category->id && $o['label'] === 'Mukena')));
    });

    it('updates a voucher and records before and after in the audit log (FR-20)', function () {
        $voucher = voucher(['used_count' => 3]);

        $this->actingAs(voucherAdmin(), 'admin')
            ->put("/admin/vouchers/{$voucher->id}", voucherInput(['code' => 'HEMAT20', 'type' => 'fixed', 'value' => '30000', 'quota' => '3']))
            ->assertSessionHasNoErrors();

        expect($voucher->refresh()->only(['value', 'quota', 'used_count']))->toBe(['value' => 30_000, 'quota' => 3, 'used_count' => 3]);
        $log = ActivityLog::query()->where('event', 'admin.vouchers.update')->latest('id')->firstOrFail();
        expect($log->properties['changes'][0]['fields']['value'])->toEqual(['from' => 20_000, 'to' => 30_000]);
    });

    it('does not set the quota below what was already used', function () {
        $voucher = voucher(['used_count' => 3]);

        $this->actingAs(voucherAdmin(), 'admin')
            ->put("/admin/vouchers/{$voucher->id}", voucherInput(['code' => 'HEMAT20', 'quota' => '2']))
            ->assertSessionHasErrors(['quota' => 'Voucher ini sudah dipakai 3 kali; kuota tidak bisa kurang dari itu.']);
        expect($voucher->refresh()->quota)->toBeNull();
    });

    it('ignores a used count sent by the browser (T6)', function () {
        $this->actingAs(voucherAdmin(), 'admin')->post('/admin/vouchers', voucherInput(['used_count' => 40]));

        expect(Voucher::sole()->used_count)->toBe(0);
    });

    it('deletes a voucher, after which its code can be used again', function () {
        $voucher = voucher();
        $category = Category::factory()->create();
        $voucher->syncCategories([$category->id]);

        $this->actingAs(voucherAdmin(), 'admin')->delete("/admin/vouchers/{$voucher->id}")
            ->assertRedirect('/admin/vouchers')
            ->assertSessionHas('flash.success', 'Voucher HEMAT20 dihapus.');
        expect(Voucher::count())->toBe(0)->and(Voucher::withTrashed()->count())->toBe(1);

        $this->actingAs(voucherAdmin(), 'admin')->post('/admin/vouchers', voucherInput(['code' => 'HEMAT20']))->assertSessionHasNoErrors();
        // Kategori yang dulu dipakai voucher terhapus boleh dihapus.
        $this->actingAs(voucherAdmin(), 'admin')->delete("/admin/categories/{$category->id}")->assertSessionHasNoErrors();
    });

    it('keeps a category that a voucher is limited to', function () {
        $category = Category::factory()->create();
        voucher()->syncCategories([$category->id]);

        $this->actingAs(voucherAdmin(), 'admin')->delete("/admin/categories/{$category->id}")
            ->assertSessionHasErrors(['category' => 'Kategori masih dipakai, mis. oleh voucher. Lepaskan dulu dari sana.']);
        expect(Category::count())->toBe(1);
    });
});
