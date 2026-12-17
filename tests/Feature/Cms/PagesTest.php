<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Cms\Infrastructure\Models\Page;
use Modules\Identity\Database\Seeders\AdminRbacSeeder;
use Modules\Identity\Domain\Enums\AdminRole;
use Modules\Identity\Infrastructure\Models\AdminUser;

beforeEach(function () {
    $this->seed(AdminRbacSeeder::class);
});

function cmsAdmin(AdminRole $role = AdminRole::CatalogAdmin): AdminUser
{
    return AdminUser::factory()->withRole($role)->withTwoFactorConfirmed()->create();
}

/** @param array<string, mixed> $attributes */
function publishedPage(array $attributes = []): Page
{
    return Page::query()->create([
        'slug' => 'cara-belanja',
        'title' => 'Cara belanja',
        'body' => "## Langkah\n\n1. Pilih produk\n2. Bayar",
        'is_published' => true,
        ...$attributes,
    ]);
}

describe('legal pages ship as drafts (NFR-10)', function () {
    it('starts with a privacy policy and terms that still need the owner to fill in', function () {
        $pages = Page::query()->orderBy('slug')->get()->keyBy('slug');

        expect($pages->keys()->all())->toBe(['kebijakan-privasi', 'syarat-ketentuan'])
            ->and($pages->every(fn (Page $page) => ! $page->is_published))->toBeTrue()
            ->and($pages['kebijakan-privasi']->body)->toContain('[ISI:')->toContain('Xendit')->toContain('JNE')->toContain('Google')
            ->and($pages['syarat-ketentuan']->body)->toContain('[ISI:');
    });

    it('leaves only the store contact for the owner to fill in', function () {
        Page::all()->each(function (Page $page) {
            expect(Page::placeholdersIn($page->body))->toBe(1)
                ->and($page->body)->toContain('Velvet Muse')->toContain('[ISI: email atau nomor WhatsApp toko]');
        });
    });

    it('replaces an untouched old draft but never text the owner edited or published', function () {
        $migration = require base_path('Modules/Cms/Database/migrations/2026_12_17_100001_refresh_untouched_legal_drafts.php');
        $terms = Page::where('slug', 'syarat-ketentuan')->sole();
        $privacy = Page::where('slug', 'kebijakan-privasi')->sole();
        $then = '2026-12-11 08:00:00+07';
        $old = fn (Page $page, array $values) => DB::table('pages')->where('id', $page->id)
            ->update(['body' => 'Draf lama', 'created_at' => $then, 'updated_at' => $then, ...$values]);

        $old($terms, []);
        $old($privacy, ['updated_at' => '2026-12-12 08:00:00+07']);
        $migration->up();
        expect($terms->refresh()->body)->toContain('## Komplain, penukaran, dan pengembalian dana')
            ->and($terms->is_published)->toBeFalse()
            ->and($privacy->refresh()->body)->toBe('Draf lama');

        $old($terms, ['is_published' => true]);
        $migration->up();
        expect($terms->refresh()->body)->toBe('Draf lama');
    });

    it('replaces drafts that still carry the old text, even after an admin saved them', function () {
        $migration = require base_path('Modules/Cms/Database/migrations/2026_12_17_200001_replace_old_legal_drafts.php');
        $terms = Page::where('slug', 'syarat-ketentuan')->sole();
        $privacy = Page::where('slug', 'kebijakan-privasi')->sole();
        $fresh = $terms->body;

        $terms->update(['body' => "> **Draf.** Lengkapi\n\n[ISI: nama] [ISI: alamat]"]);
        $privacy->update(['body' => 'Teks pemilik, kontak di [ISI: email]']);
        $migration->up();
        expect($terms->refresh()->body)->toBe($fresh)
            ->and($privacy->refresh()->body)->toBe('Teks pemilik, kontak di [ISI: email]');

        $terms->update(['body' => '[ISI: a] [ISI: b]', 'is_published' => true]);
        $migration->up();
        expect($terms->refresh()->body)->toBe('[ISI: a] [ISI: b]');
    });

    it('counts the placeholders left before publishing', function () {
        $page = Page::where('slug', 'syarat-ketentuan')->sole();
        $count = substr_count($page->body, '[ISI:');

        $this->actingAs(cmsAdmin(), 'admin')
            ->put("/admin/pages/{$page->id}", ['title' => $page->title, 'slug' => $page->slug, 'body' => $page->body, 'is_published' => true])
            ->assertSessionHasErrors(['body' => "Masih ada {$count} bagian bertanda [ISI: …]. Lengkapi dulu sebelum menayangkan."]);
        expect($page->refresh()->is_published)->toBeFalse();

        $this->actingAs(cmsAdmin(), 'admin')
            ->put("/admin/pages/{$page->id}", ['title' => $page->title, 'slug' => $page->slug, 'body' => 'Isi final.', 'is_published' => true])
            ->assertSessionHasNoErrors();
        expect($page->refresh()->is_published)->toBeTrue();
    });
});

describe('managing pages (FR-16)', function () {
    it('lists pages for the content team', function () {
        $this->actingAs(cmsAdmin(), 'admin')->get('/admin/pages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Admin/Pages/Index')
                ->has('pages', 2)
                ->where('pages.0.slug', 'kebijakan-privasi')
                ->where('pages.0.is_published', false)
                ->where('pages.0.placeholders', fn ($n) => $n > 0)
                ->where('pages.0.required', true));
    });

    it('creates a page with a slug from the title', function () {
        $this->actingAs(cmsAdmin(), 'admin')
            ->post('/admin/pages', ['title' => 'Kebijakan Retur', 'slug' => '', 'body' => 'Retur 7 hari.', 'meta_description' => 'Cara retur.'])
            ->assertRedirect('/admin/pages')
            ->assertSessionHas('flash.success', 'Halaman Kebijakan Retur disimpan.');

        expect(Page::where('slug', 'kebijakan-retur')->sole()->only(['title', 'is_published', 'meta_description']))
            ->toBe(['title' => 'Kebijakan Retur', 'is_published' => false, 'meta_description' => 'Cara retur.']);
    });

    it('validates the form', function (array $input, string $field) {
        $this->actingAs(cmsAdmin(), 'admin')
            ->post('/admin/pages', ['title' => 'FAQ', 'body' => 'Isi', ...$input])
            ->assertSessionHasErrors($field);
    })->with([
        'slug taken' => [['slug' => 'kebijakan-privasi'], 'slug'],
        'bad slug' => [['slug' => 'Info Kami!'], 'slug'],
        'no body' => [['body' => ''], 'body'],
        'body too long' => [['body' => str_repeat('a', 50_001)], 'body'],
        'meta too long' => [['meta_description' => str_repeat('a', 161)], 'meta_description'],
    ]);

    it('deletes optional pages but keeps the legal ones', function () {
        $optional = publishedPage();
        $privacy = Page::where('slug', 'kebijakan-privasi')->sole();
        $admin = cmsAdmin();

        $this->actingAs($admin, 'admin')->delete("/admin/pages/{$privacy->id}")
            ->assertSessionHasErrors(['page' => 'Halaman ini wajib ada. Sembunyikan saja bila belum siap.']);
        $this->actingAs($admin, 'admin')->delete("/admin/pages/{$optional->id}")->assertRedirect('/admin/pages');

        expect(Page::pluck('slug')->sort()->values()->all())->toBe(['kebijakan-privasi', 'syarat-ketentuan']);
    });

    it('keeps the slug of the legal pages fixed', function () {
        $privacy = Page::where('slug', 'kebijakan-privasi')->sole();

        $this->actingAs(cmsAdmin(), 'admin')
            ->put("/admin/pages/{$privacy->id}", ['title' => 'Privasi', 'slug' => 'privasi', 'body' => 'x'])
            ->assertSessionHasErrors(['slug' => 'Slug halaman wajib tidak bisa diubah; tautannya dipakai di form daftar dan Google.']);
    });

    it('is for super admin and catalog admin (cms.manage)', function (AdminRole $role, int $status) {
        $this->actingAs(cmsAdmin($role), 'admin')->get('/admin/pages')->assertStatus($status);
    })->with([
        'catalog admin' => [AdminRole::CatalogAdmin, 200],
        'super admin' => [AdminRole::SuperAdmin, 200],
        'order admin' => [AdminRole::OrderAdmin, 403],
        'warehouse' => [AdminRole::WarehouseStaff, 403],
    ]);
});

describe('storefront pages', function () {
    it('renders a published page from Markdown', function () {
        publishedPage(['meta_title' => 'Panduan belanja', 'meta_description' => 'Langkah belanja.']);

        $this->get('/info/cara-belanja')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cms/Show')
                ->where('page.title', 'Cara belanja')
                ->where('page.meta_title', 'Panduan belanja')
                ->where('page.meta_description', 'Langkah belanja.')
                ->where('page.body_html', fn (string $html) => str_contains($html, '<h2>Langkah</h2>') && str_contains($html, '<li>Pilih produk</li>')));
    });

    it('strips raw HTML and unsafe links that an admin account could inject (T7)', function () {
        publishedPage(['body' => "Halo <script>alert(1)</script> <img src=x onerror=alert(1)>\n\n[klik](javascript:alert(1)) [aman](https://jne.co.id)"]);

        $this->get('/info/cara-belanja')->assertInertia(fn (Assert $page) => $page->where('page.body_html', function (string $html) {
            return ! str_contains($html, '<script') && ! str_contains($html, '<img') && ! str_contains($html, 'javascript:')
                && str_contains($html, 'href="https://jne.co.id"');
        }));
    });

    it('hides drafts and unknown pages', function () {
        $this->get('/info/kebijakan-privasi')->assertNotFound();
        $this->get('/info/tidak-ada')->assertNotFound();
    });

    it('lists published pages in the shop footer and refreshes after a change', function () {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('store.pages', []));

        $terms = Page::where('slug', 'syarat-ketentuan')->sole();
        $this->actingAs(cmsAdmin(), 'admin')
            ->put("/admin/pages/{$terms->id}", ['title' => 'Syarat & Ketentuan', 'slug' => 'syarat-ketentuan', 'body' => 'Final.', 'is_published' => true])
            ->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('store.pages', [['slug' => 'syarat-ketentuan', 'title' => 'Syarat & Ketentuan']]));
    });
});
