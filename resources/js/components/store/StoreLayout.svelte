<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import Heart from '@lucide/svelte/icons/heart';
    import Package from '@lucide/svelte/icons/package';
    import Search from '@lucide/svelte/icons/search';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import ShoppingBag from '@lucide/svelte/icons/shopping-bag';
    import Truck from '@lucide/svelte/icons/truck';
    import UserRound from '@lucide/svelte/icons/user-round';
    import type { Snippet } from 'svelte';
    import { brandIcons } from '@/lib/brandIcons';
    import { cartCount } from '@/lib/cartCount.svelte';
    import type { StoreExternalLink, StoreSharedProps } from '@/types/store';

    interface Props {
        children: Snippet;
    }

    let { children }: Props = $props();

    let shared = $derived($page.props as unknown as StoreSharedProps);
    let customer = $derived(shared.auth?.customer ?? null);
    let categories = $derived(shared.store?.categories ?? []);
    let pages = $derived(shared.store?.pages ?? []);
    let social = $derived(shared.store?.social ?? []);
    let apps = $derived(shared.store?.apps ?? []);
    let cartPieces = $derived(cartCount(shared.store?.cart_count ?? 0));
    let cartLabel = $derived(cartPieces > 0 ? `Keranjang, ${cartPieces} barang` : 'Keranjang');
    let path = $derived($page.url.split('?')[0] ?? '');
    // Tahun di zona waktu toko agar hasil SSR dan browser sama.
    const year = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', year: 'numeric' }).format(new Date());
    // Kata kunci yang sedang dicari tetap terlihat di kotak pencarian.
    let keyword = $derived(path === '/search' ? ((shared as unknown as { filters?: { q?: string | null } }).filters?.q ?? '') : '');

    function search(event: SubmitEvent) {
        event.preventDefault();
        const q = String(new FormData(event.currentTarget as HTMLFormElement).get('q') ?? '').trim();
        router.get(q === '' ? '/search' : `/search?q=${encodeURIComponent(q)}`);
    }

    /** 'page' di kategori itu sendiri, 'true' di salah satu subkategorinya. */
    function categoryCurrent(slug: string, children: { slug: string }[]): 'page' | 'true' | undefined {
        if (path === `/c/${slug}`) {
            return 'page';
        }

        return children.some((child) => path === `/c/${child.slug}`) ? 'true' : undefined;
    }
</script>

<!-- Setinggi layar dan konten mengisi sisa ruang: footer tetap di dasar layar walau halamannya pendek. -->
<div class="store flex min-h-dvh flex-col">
<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:text-on-primary">
    Lewati ke konten
</a>

{#snippet menuIcon(href: string, label: string, Icon: typeof Heart, current: boolean, count = 0)}
    <Link {href} aria-label={label} title={label} aria-current={current ? 'page' : undefined}
        class="relative grid size-11 place-items-center rounded-full text-on-surface-variant hover:bg-surface-low hover:text-primary focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary active:scale-[0.98] aria-[current=page]:text-primary">
        <Icon class="size-5.5" strokeWidth={current ? 2.25 : 1.75} aria-hidden="true" />
        {#if count > 0}
            <span class="absolute top-1 right-0.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-primary px-1 text-[0.6875rem] leading-none font-semibold text-on-primary tabular-nums ring-2 ring-white">
                {count > 99 ? '99+' : count}
            </span>
        {/if}
    </Link>
{/snippet}

<header class="relative bg-surface-lowest shadow-rest">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3 sm:px-6 lg:py-4">
        <Link href="/" class="shrink-0 rounded-md">
            <!-- Di layar sempit hanya ikon M supaya menu akun tetap muat di baris yang sama. -->
            <img src="/images/brand/velvet-muse.webp" alt="Velvet Muse" width="670" height="96" class="hidden h-8 w-auto sm:block" />
            <img src="/images/brand/velvet-muse-mark.webp" alt="Velvet Muse" width="147" height="96" class="h-8 w-auto sm:hidden" />
        </Link>

        <form role="search" action="/search" method="get" onsubmit={search} class="relative order-last w-full sm:order-none sm:w-auto sm:max-w-xl sm:flex-1">
            <label for="cari-produk" class="sr-only">Cari produk</label>
            <Search class="pointer-events-none absolute top-1/2 left-4 size-4.5 -translate-y-1/2 text-on-surface-variant" strokeWidth={1.75} aria-hidden="true" />
            <input id="cari-produk" name="q" type="search" value={keyword} placeholder="Cari gamis, kemeja, sepatu…" autocomplete="off" enterkeyhint="search"
                class="h-11 w-full rounded-full border border-outline-variant bg-surface pr-4 pl-11 text-base text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:bg-surface-lowest focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 sm:text-sm" />
        </form>

        <!-- Margin kanan negatif: yang sejajar dengan tepi konten adalah ikonnya, bukan area sentuhnya. -->
        <nav aria-label="Menu akun" class="-mr-3 flex items-center">
            {@render menuIcon('/cart', cartLabel, ShoppingBag, path === '/cart', cartPieces)}
            {#if customer}
                {@render menuIcon('/account/wishlist', 'Wishlist', Heart, path === '/account/wishlist')}
                {@render menuIcon('/account/orders', 'Pesanan', Package, path.startsWith('/account/orders'))}
                {@render menuIcon('/account', `Akun ${customer.name}`, UserRound, path === '/account')}
            {:else}
                {@render menuIcon('/login', 'Masuk', UserRound, path === '/login')}
            {/if}
        </nav>
    </div>

    {#if categories.length > 0}
        <nav aria-label="Kategori">
            <ul class="mx-auto flex max-w-7xl gap-1 overflow-x-auto px-1 text-sm whitespace-nowrap [scrollbar-width:none] sm:px-3 [&::-webkit-scrollbar]:hidden">
                {#each categories as category (category.slug)}
                    {@const current = categoryCurrent(category.slug, category.children)}
                    <li>
                        <Link href={`/c/${category.slug}`} aria-current={current}
                            class="block border-b-2 px-3 py-2.5 hover:text-primary focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary {current ? 'border-accent text-primary' : 'border-transparent text-on-surface-variant'}">
                            {category.name}
                        </Link>
                    </li>
                {/each}
            </ul>
        </nav>
    {/if}
</header>

<div id="konten" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:py-8">
    {@render children()}
</div>

{#snippet column(id: string, title: string, links: { href: string; label: string }[])}
    <nav aria-labelledby={id} class="grid content-start gap-3">
        <h2 {id} class="text-base font-semibold text-white">{title}</h2>
        <ul class="grid gap-2 text-sm">
            {#each links as link (link.href)}
                <li>
                    <Link href={link.href} aria-current={path === link.href ? 'page' : undefined}
                        class="text-on-primary-container/85 hover:text-white hover:underline aria-[current=page]:text-white">
                        {link.label}
                    </Link>
                </li>
            {/each}
        </ul>
    </nav>
{/snippet}

{#snippet brandIcon(id: string, size: string)}
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class={size}><path d={brandIcons[id]?.path} /></svg>
{/snippet}

{#snippet external(link: StoreExternalLink, withName: boolean)}
    <a href={link.url} target="_blank" rel="noopener noreferrer" aria-label={withName ? undefined : brandIcons[link.id]?.name}
        class={withName
            ? 'inline-flex items-center gap-2.5 text-on-primary-container/85 hover:text-white hover:underline'
            : 'grid size-11 place-items-center rounded-control border border-white/20 bg-white/10 text-white hover:bg-white/20'}>
        {@render brandIcon(link.id, withName ? 'size-4 shrink-0' : 'size-5')}
        {#if withName}<span translate="no">{brandIcons[link.id]?.name}</span>{/if}
    </a>
{/snippet}

<!-- Gradasi memakai biru pita logo; ring fokus putih agar terlihat di atas navy. -->
<footer class="mt-12 bg-linear-to-br from-primary-container to-primary lg:mt-18 text-on-primary-container/85 [&_a]:focus-visible:outline-2 [&_a]:focus-visible:outline-offset-2 [&_a]:focus-visible:outline-white">
    <div class="mx-auto grid max-w-7xl grid-cols-2 gap-x-8 gap-y-10 px-4 py-12 sm:px-6 lg:py-16 sm:grid-cols-[repeat(4,auto)] sm:justify-between lg:grid-flow-col lg:grid-cols-none">
        <div class="col-span-full grid content-start gap-3 lg:col-span-1">
            <Link href="/" class="justify-self-start rounded-md">
                <img src="/images/brand/velvet-muse-light.webp" alt="Velvet Muse" width="670" height="96" loading="lazy" class="h-8 w-auto" />
            </Link>
            <p class="max-w-xs text-sm text-pretty">
                Busana untuk sehari-hari, ibadah, dan bepergian. Pilih ukuran dan warna, bayar online, lacak paket dari akun Anda.
            </p>
        </div>

        {#if categories.length > 0}
            {@render column('footer-belanja', 'Belanja', [
                ...categories.slice(0, 6).map((category) => ({ href: `/c/${category.slug}`, label: category.name })),
                { href: '/search', label: 'Semua produk' },
            ])}
        {/if}

        {#if pages.length > 0}
            {@render column('footer-informasi', 'Informasi', pages.map((info) => ({ href: `/info/${info.slug}`, label: info.title })))}
        {/if}

        {@render column('footer-akun', 'Akun', customer
            ? [
                { href: '/account', label: 'Akun saya' },
                { href: '/account/orders', label: 'Pesanan saya' },
                { href: '/account/wishlist', label: 'Wishlist' },
                { href: '/cart', label: 'Keranjang' },
            ]
            : [
                { href: '/login', label: 'Masuk' },
                { href: '/register', label: 'Daftar' },
                { href: '/cart', label: 'Keranjang' },
            ])}

        {#if social.length > 0 || apps.length > 0}
            <!-- Dua kolom dalam satu blok agar "Unduh aplikasi" selalu di samping "Ikuti kami", juga di HP. -->
            <div class="grid content-start {social.length > 0 && apps.length > 0 ? 'col-span-2 grid-cols-subgrid' : ''}">
                {#if social.length > 0}
                    <nav aria-labelledby="footer-sosial" class="grid content-start gap-3">
                        <h2 id="footer-sosial" class="text-base font-semibold text-white">Ikuti kami</h2>
                        <ul class="grid gap-2 text-sm">
                            {#each social as link (link.id)}
                                <li>{@render external(link, true)}</li>
                            {/each}
                        </ul>
                    </nav>
                {/if}
                {#if apps.length > 0}
                    <nav aria-labelledby="footer-aplikasi" class="grid content-start gap-3">
                        <h2 id="footer-aplikasi" class="text-base font-semibold text-white">Unduh aplikasi</h2>
                        <ul class="flex gap-2">
                            {#each apps as link (link.id)}
                                <li>{@render external(link, false)}</li>
                            {/each}
                        </ul>
                    </nav>
                {/if}
            </div>
        {/if}
    </div>

    <div class="border-t border-white/15">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-5 text-xs sm:px-6">
            <ul class="flex flex-wrap gap-x-5 gap-y-2">
                <li class="flex items-center gap-1.5">
                    <ShieldCheck class="size-4 text-emerald-300" strokeWidth={1.75} />
                    <span>Pembayaran aman via <span translate="no">Xendit</span></span>
                </li>
                <li class="flex items-center gap-1.5">
                    <Truck class="size-4 text-sky-300" strokeWidth={1.75} />
                    <span>Dikirim <span translate="no">JNE</span>, resi otomatis</span>
                </li>
            </ul>
            <p>© {year} <span translate="no">Velvet Muse</span></p>
        </div>
    </div>
</footer>
</div>
