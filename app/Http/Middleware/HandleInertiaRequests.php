<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Modules\Cart\Domain\Contracts\CurrentCart;
use Modules\Catalog\Domain\Contracts\CategoryMenu;
use Modules\Catalog\Domain\Contracts\MenuCategory;
use Modules\Cms\Domain\Contracts\PageLink;
use Modules\Cms\Domain\Contracts\PageLinks;
use Modules\Customer\Infrastructure\Models\Customer;
use Modules\Identity\Infrastructure\Models\AdminUser;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Dipakai layout admin untuk nama dan menu sesuai permission. Menu hanya tampilan;
            // setiap route tetap dijaga middleware admin.permission.
            'auth' => fn () => [
                'admin' => ($admin = $request->user('admin')) instanceof AdminUser ? [
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'permissions' => $admin->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
                // Header storefront: tautan Akun atau Masuk. Hanya nama, tanpa email.
                'customer' => ($customer = $request->user('web')) instanceof Customer ? [
                    'name' => $customer->name,
                ] : null,
            ],
            // Menu kategori dan tanda keranjang di header toko; panel admin tidak memakainya.
            'store' => fn () => $request->is('admin', 'admin/*') ? null : [
                'categories' => array_map(fn (MenuCategory $category) => $category->toArray(), app(CategoryMenu::class)->tree()),
                'cart_count' => app(CurrentCart::class)->pieces(),
                // Footer dan tautan persetujuan di form daftar: hanya halaman yang sudah tayang.
                'pages' => array_map(fn (PageLink $page) => $page->toArray(), app(PageLinks::class)->published()),
                'social' => $this->storeLinks('social'),
                'apps' => $this->storeLinks('apps'),
            ],
            'flash' => fn () => [
                'success' => $request->session()->get('flash.success'),
            ],
        ];
    }

    /**
     * Tautan footer dari config/store.php. Alamat kosong atau tanpa https:// tidak ditampilkan.
     *
     * @return list<array{id: string, url: string}>
     */
    private function storeLinks(string $group): array
    {
        $links = [];

        foreach (config()->array("store.{$group}") as $id => $url) {
            if (is_string($url) && str_starts_with($url, 'https://')) {
                $links[] = ['id' => (string) $id, 'url' => $url];
            }
        }

        return $links;
    }
}
