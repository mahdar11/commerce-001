<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import type { AdminSharedProps } from '@/types/admin';

    interface Props {
        title: string;
        children: Snippet;
        actions?: Snippet;
    }

    let { title, children, actions }: Props = $props();

    // Menu hanya tampilan; setiap route tetap dijaga middleware admin.permission di server.
    const navigation = [
        { href: '/admin', label: 'Dasbor', permission: 'admin.access' },
        { href: '/admin/orders', label: 'Pesanan', permission: 'orders.view' },
        { href: '/admin/products', label: 'Produk', permission: 'catalog.manage' },
        { href: '/admin/inventory', label: 'Stok', permission: 'inventory.adjust' },
        { href: '/admin/categories', label: 'Kategori', permission: 'catalog.manage' },
        { href: '/admin/brands', label: 'Brand', permission: 'catalog.manage' },
        { href: '/admin/tags', label: 'Tag', permission: 'catalog.manage' },
        { href: '/admin/size-charts', label: 'Size chart', permission: 'catalog.manage' },
        { href: '/admin/vouchers', label: 'Voucher', permission: 'vouchers.manage' },
        { href: '/admin/banners', label: 'Banner', permission: 'cms.manage' },
        { href: '/admin/pages', label: 'Halaman', permission: 'cms.manage' },
        { href: '/admin/attributes', label: 'Atribut', permission: 'catalog.manage' },
        { href: '/admin/resellers', label: 'Reseller', permission: 'resellers.approve' },
        { href: '/admin/audit', label: 'Audit log', permission: 'audit.view' },
    ];

    let shared = $derived($page.props as unknown as AdminSharedProps);
    let admin = $derived(shared.auth?.admin ?? null);
    let flash = $derived(shared.flash?.success ?? null);
    let items = $derived(navigation.filter((item) => admin?.permissions.includes(item.permission)));

    function isCurrent(href: string): boolean {
        const path = $page.url.split('?')[0];

        return href === '/admin' ? path === '/admin' : path.startsWith(href);
    }

    function logout() {
        router.post('/admin/logout');
    }
</script>

<svelte:head>
    <title>{title} · Admin</title>
</svelte:head>

<div class="min-h-screen bg-neutral-50">
    <header class="border-b border-neutral-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <nav aria-label="Menu admin" class="flex items-center gap-1">
                {#each items as item (item.href)}
                    <Link
                        href={item.href}
                        aria-current={isCurrent(item.href) ? 'page' : undefined}
                        class="rounded-md px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100 aria-[current=page]:bg-neutral-900 aria-[current=page]:text-white"
                    >
                        {item.label}
                    </Link>
                {/each}
            </nav>
            <div class="flex items-center gap-3 text-sm">
                {#if admin}
                    <span class="text-neutral-600">{admin.name}</span>
                {/if}
                <button
                    type="button"
                    onclick={logout}
                    class="rounded-md border border-neutral-300 px-3 py-2 font-medium text-neutral-800 hover:bg-neutral-100"
                >
                    Keluar
                </button>
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-6xl gap-6 px-4 py-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold text-neutral-900">{title}</h1>
            {@render actions?.()}
        </div>

        {#if flash}
            <p role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                {flash}
            </p>
        {/if}

        {@render children()}
    </main>
</div>
