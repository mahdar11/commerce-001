<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Cms\Infrastructure\Models\Banner;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
    config(['catalog.images.disk' => 'catalog-images', 'app.url' => 'https://toko.test']);
    $this->disk = Storage::fake('catalog-images');
    // 12 Desember 2026 pukul 10.00 WIB.
    Carbon::setTestNow('2026-12-12T03:00:00Z');
});

function bannerAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/**
 * @param  array<string, mixed>  $override
 * @return array<string, mixed>
 */
function bannerInput(array $override = []): array
{
    return [
        'title' => 'Koleksi Lebaran, diskon 20%',
        'link_url' => '/t/lebaran',
        'image' => UploadedFile::fake()->image('banner lebaran.jpg', 1600, 640),
        'starts_at' => '',
        'ends_at' => '',
        'sort_order' => '1',
        'is_active' => '1',
        ...$override,
    ];
}

describe('managing banners (FR-16)', function () {
    it('saves a banner with its image re-encoded under a random name (T11)', function () {
        $this->actingAs(bannerAdmin(), 'admin')
            ->post('/admin/banners', bannerInput(['starts_at' => '2026-12-20T08:00', 'ends_at' => '2026-12-31T23:59']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/banners')
            ->assertSessionHas('flash.success', 'Banner Koleksi Lebaran, diskon 20% disimpan.');

        $banner = Banner::sole();
        expect($banner->only(['title', 'link_url', 'sort_order', 'is_active']))
            ->toBe(['title' => 'Koleksi Lebaran, diskon 20%', 'link_url' => '/t/lebaran', 'sort_order' => 1, 'is_active' => true])
            ->and($banner->image_path)->toMatch('#^banners/[0-9a-z]{26}\.webp$#')
            // Jadwal diisi dalam WIB dan disimpan sebagai UTC.
            ->and($banner->starts_at?->toIso8601ZuluString())->toBe('2026-12-20T01:00:00Z')
            ->and($banner->ends_at?->toIso8601ZuluString())->toBe('2026-12-31T16:59:00Z');

        $this->disk->assertExists($banner->image_path);
        expect(getimagesizefromstring((string) $this->disk->get($banner->image_path))[2])->toBe(IMAGETYPE_WEBP);
    });

    it('validates the form', function (array $input, string $field) {
        $this->actingAs(bannerAdmin(), 'admin')
            ->post('/admin/banners', bannerInput($input))
            ->assertSessionHasErrors($field);

        expect(Banner::count())->toBe(0)->and($this->disk->allFiles())->toBe([]);
    })->with([
        'no title' => [['title' => ' '], 'title'],
        'no image' => [['image' => null], 'image'],
        'bad start' => [['starts_at' => 'besok'], 'starts_at'],
        'ends before it starts' => [['starts_at' => '2026-12-20T08:00', 'ends_at' => '2026-12-20T08:00'], 'ends_at'],
        'negative order' => [['sort_order' => '-1'], 'sort_order'],
    ]);

    it('rejects a file that only pretends to be an image (T11)', function () {
        $file = UploadedFile::fake()->createWithContent('banner.jpg', '<?php echo 1;');

        $this->actingAs(bannerAdmin(), 'admin')
            ->post('/admin/banners', bannerInput(['image' => $file]))
            ->assertSessionHasErrors('image');

        expect(Banner::count())->toBe(0)->and($this->disk->allFiles())->toBe([]);
    });

    it('only links to pages of this shop (T16)', function (string $link) {
        $this->actingAs(bannerAdmin(), 'admin')
            ->post('/admin/banners', bannerInput(['link_url' => $link]))
            ->assertSessionHasErrors(['link_url' => 'Tautan harus ke halaman toko ini, mis. /t/lebaran atau /c/gamis.']);
    })->with([
        'other site' => ['https://evil.test/promo'],
        'look-alike host' => ['https://toko.test.evil.test/promo'],
        'protocol relative' => ['//evil.test'],
        'backslash' => ['/\\evil.test'],
        'script' => ['javascript:alert(1)'],
        'tab inside' => ["/\t/evil.test"],
        'no slash' => ['promo'],
    ]);

    it('shortens a pasted link of this shop to its path, and allows no link', function (string $link, ?string $saved) {
        $this->actingAs(bannerAdmin(), 'admin')
            ->post('/admin/banners', bannerInput(['link_url' => $link]))
            ->assertSessionHasNoErrors();

        expect(Banner::sole()->link_url)->toBe($saved);
    })->with([
        'own url' => ['https://toko.test/c/gamis?brand=zahra', '/c/gamis?brand=zahra'],
        'own home' => ['https://toko.test', '/'],
        'empty' => ['', null],
    ]);

    it('keeps the image when only the text changes, and replaces the file when a new one is uploaded', function () {
        $this->disk->put('banners/lama.webp', 'x');
        $banner = Banner::factory()->create(['image_path' => 'banners/lama.webp']);
        $admin = bannerAdmin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/banners/{$banner->id}", bannerInput(['_method' => 'put', 'title' => 'Judul baru', 'image' => null, 'is_active' => '0']))
            ->assertSessionHasNoErrors();
        expect($banner->refresh()->only(['title', 'image_path', 'is_active']))
            ->toBe(['title' => 'Judul baru', 'image_path' => 'banners/lama.webp', 'is_active' => false]);

        $this->actingAs($admin, 'admin')
            ->post("/admin/banners/{$banner->id}", bannerInput(['_method' => 'put']))
            ->assertSessionHasNoErrors();
        $this->disk->assertMissing('banners/lama.webp');
        $this->disk->assertExists($banner->refresh()->image_path);
    });

    it('deletes a banner with its file', function () {
        $this->disk->put('banners/lama.webp', 'x');
        $banner = Banner::factory()->create(['image_path' => 'banners/lama.webp']);

        $this->actingAs(bannerAdmin(), 'admin')->delete("/admin/banners/{$banner->id}")->assertRedirect('/admin/banners');

        expect(Banner::count())->toBe(0);
        $this->disk->assertMissing('banners/lama.webp');
    });

    it('lists banners in display order with their status', function () {
        Banner::factory()->create(['title' => 'Mati', 'is_active' => false, 'sort_order' => 4]);
        Banner::factory()->create(['title' => 'Selesai', 'ends_at' => now(), 'sort_order' => 3]);
        Banner::factory()->create(['title' => 'Nanti', 'starts_at' => now()->addMinute(), 'sort_order' => 2]);
        Banner::factory()->create(['title' => 'Tayang', 'starts_at' => now(), 'sort_order' => 1]);

        $this->actingAs(bannerAdmin(), 'admin')->get('/admin/banners')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Admin/Banners/Index')
                ->where('banners', fn ($rows) => collect($rows)->pluck('status', 'title')->all()
                    === ['Tayang' => 'live', 'Nanti' => 'scheduled', 'Selesai' => 'ended', 'Mati' => 'off'])
                ->where('banners.0.status_label', 'Tayang'));
    });

    it('fills the edit form with the schedule in WIB', function () {
        $banner = Banner::factory()->create(['starts_at' => '2026-12-20T01:00:00Z']);

        $this->actingAs(bannerAdmin(), 'admin')->get("/admin/banners/{$banner->id}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Admin/Banners/Edit')
                ->where('banner.starts_at', '2026-12-20T08:00')
                ->where('banner.ends_at', null));
    });

    it('is for super admin and catalog admin (cms.manage)', function (AdminRole $role, int $status) {
        $this->actingAs(bannerAdmin($role), 'admin')->get('/admin/banners')->assertStatus($status);
    })->with([
        'catalog admin' => [AdminRole::CatalogAdmin, 200],
        'super admin' => [AdminRole::SuperAdmin, 200],
        'order admin' => [AdminRole::OrderAdmin, 403],
        'warehouse' => [AdminRole::WarehouseStaff, 403],
    ]);
});

describe('banners on the home page', function () {
    it('shows only the banners that are on right now, in order', function () {
        Banner::factory()->create(['title' => 'Kedua', 'sort_order' => 2, 'link_url' => null, 'image_path' => 'banners/b.webp']);
        Banner::factory()->create(['title' => 'Pertama', 'sort_order' => 1, 'link_url' => '/t/lebaran', 'image_path' => 'banners/a.webp',
            'starts_at' => now(), 'ends_at' => now()->addSecond()]);
        Banner::factory()->create(['starts_at' => now()->addSecond()]);
        Banner::factory()->create(['ends_at' => now()]);
        Banner::factory()->create(['is_active' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('banners', [
            ['title' => 'Pertama', 'image_url' => $this->disk->url('banners/a.webp'), 'link_url' => '/t/lebaran'],
            ['title' => 'Kedua', 'image_url' => $this->disk->url('banners/b.webp'), 'link_url' => null],
        ]));
    });

    it('shows at most three', function () {
        Banner::factory()->count(4)->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('banners', 3));
    });

    it('is an empty list without banners', function () {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('banners', []));
    });
});
