<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import type { StoreSharedProps } from '@/types/store';

    interface Props {
        children: Snippet;
    }

    let { children }: Props = $props();

    let shared = $derived($page.props as unknown as StoreSharedProps);
    let customer = $derived(shared.auth?.customer ?? null);
    let categories = $derived(shared.store?.categories ?? []);
    let pages = $derived(shared.store?.pages ?? []);
    let path = $derived($page.url.split('?')[0] ?? '');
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

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm">
    Lewati ke konten
</a>

<header class="border-b border-neutral-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3">
        <Link href="/" class="text-lg font-semibold tracking-tight text-neutral-900">Toko Fashion</Link>

        <form role="search" action="/search" method="get" onsubmit={search} class="order-last w-full sm:order-none sm:ml-4 sm:w-auto sm:flex-1 sm:max-w-md">
            <label for="cari-produk" class="sr-only">Cari produk</label>
            <input id="cari-produk" name="q" type="search" value={keyword} placeholder="Cari gamis, kemeja, sepatu…" autocomplete="off" enterkeyhint="search"
                class="w-full rounded-md border border-neutral-300 bg-neutral-50 px-3 py-2 text-sm placeholder:text-neutral-500 focus:bg-white" />
        </form>

        <nav aria-label="Menu akun" class="ml-auto flex items-center gap-1 text-sm font-medium">
            <Link href="/cart" aria-current={path === '/cart' ? 'page' : undefined}
                class="rounded-md px-3 py-2 text-neutral-700 hover:bg-neutral-100 aria-[current=page]:text-neutral-900 aria-[current=page]:underline">
                Keranjang
            </Link>
            {#if customer}
                <Link href="/account/wishlist" aria-current={path === '/account/wishlist' ? 'page' : undefined}
                    class="rounded-md px-3 py-2 text-neutral-700 hover:bg-neutral-100 aria-[current=page]:text-neutral-900 aria-[current=page]:underline">
                    Wishlist
                </Link>
                <Link href="/account/orders" aria-current={path.startsWith('/account/orders') ? 'page' : undefined}
                    class="rounded-md px-3 py-2 text-neutral-700 hover:bg-neutral-100 aria-[current=page]:text-neutral-900 aria-[current=page]:underline">
                    Pesanan
                </Link>
                <Link href="/account" class="rounded-md px-3 py-2 text-neutral-700 hover:bg-neutral-100">
                    Akun <span class="sr-only">{customer.name}</span>
                </Link>
            {:else}
                <Link href="/login" class="rounded-md px-3 py-2 text-neutral-700 hover:bg-neutral-100">Masuk</Link>
            {/if}
        </nav>
    </div>

    {#if categories.length > 0}
        <nav aria-label="Kategori" class="border-t border-neutral-100">
            <ul class="mx-auto flex max-w-6xl gap-1 overflow-x-auto px-4 text-sm whitespace-nowrap">
                {#each categories as category (category.slug)}
                    {@const current = categoryCurrent(category.slug, category.children)}
                    <li>
                        <Link href={`/c/${category.slug}`} aria-current={current}
                            class="block border-b-2 px-3 py-2.5 hover:text-neutral-900 {current ? 'border-neutral-900 text-neutral-900' : 'border-transparent text-neutral-700'}">
                            {category.name}
                        </Link>
                    </li>
                {/each}
            </ul>
        </nav>
    {/if}
</header>

<div id="konten" class="mx-auto max-w-6xl px-4 py-8">
    {@render children()}
</div>

{#if pages.length > 0}
    <footer class="mt-8 border-t border-neutral-200 bg-white">
        <nav aria-label="Informasi" class="mx-auto max-w-6xl px-4 py-6">
            <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-neutral-700">
                {#each pages as info (info.slug)}
                    <li>
                        <Link href={`/info/${info.slug}`} aria-current={path === `/info/${info.slug}` ? 'page' : undefined}
                            class="hover:text-neutral-900 hover:underline aria-[current=page]:font-medium aria-[current=page]:text-neutral-900">{info.title}</Link>
                    </li>
                {/each}
            </ul>
        </nav>
    </footer>
{/if}
