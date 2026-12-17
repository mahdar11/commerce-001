<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ExternalLink from '@lucide/svelte/icons/external-link';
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
        { href: '/admin/reports/sales', label: 'Laporan', permission: 'reports.view' },
        { href: '/admin/users', label: 'Pengguna', permission: 'users.manage' },
        { href: '/admin/audit', label: 'Audit log', permission: 'audit.view' },
    ];

    let shared = $derived($page.props as unknown as AdminSharedProps);
    let admin = $derived(shared.auth?.admin ?? null);
    let flash = $derived(shared.flash?.success ?? null);
    let items = $derived(navigation.filter((item) => admin?.permissions.includes(item.permission)));
    let showQueues = $derived(admin?.permissions.includes('settings.integrations') ?? false);

    function isCurrent(href: string): boolean {
        const path = $page.url.split('?')[0];

        return href === '/admin' ? path === '/admin' : path.startsWith(href);
    }

    // Di ponsel menu digeser ke samping; menu halaman ini harus tetap terlihat.
    let nav = $state<HTMLElement>();
    $effect(() => {
        const current = nav?.querySelector<HTMLElement>('[aria-current=page]');
        if (nav && current) {
            nav.scrollLeft = current.offsetLeft - (nav.clientWidth - current.offsetWidth) / 2;
        }
    });

    function logout() {
        router.post('/admin/logout');
    }
</script>

<svelte:head>
    <title>{title} · Admin</title>
</svelte:head>

<div class="min-h-screen bg-neutral-50">
    <header class="border-b border-neutral-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:flex-nowrap">
            <nav bind:this={nav} aria-label="Menu admin" class="relative order-last flex w-full items-center gap-1 overflow-x-auto whitespace-nowrap sm:order-none sm:w-auto sm:flex-wrap sm:overflow-visible">
                {#each items as item (item.href)}
                    <Link
                        href={item.href}
                        aria-current={isCurrent(item.href) ? 'page' : undefined}
                        class="rounded-md px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100 aria-[current=page]:bg-neutral-900 aria-[current=page]:text-white"
                    >
                        {item.label}
                    </Link>
                {/each}
                {#if showQueues}
                    <!-- Dasbor Horizon bukan halaman Inertia, jadi dibuka dengan link biasa. -->
                    <a
                        href="/admin/horizon"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-md px-3 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100"
                    >
                        Antrean
                        <ExternalLink class="size-3.5" aria-hidden="true" />
                        <span class="sr-only">(tab baru)</span>
                    </a>
                {/if}
            </nav>
            <div class="flex grow items-center justify-between gap-3 text-sm whitespace-nowrap sm:grow-0">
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
