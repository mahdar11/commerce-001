<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import type { StoreSharedProps } from '@/types/store';

    interface Props {
        children: Snippet;
    }

    let { children }: Props = $props();

    let customer = $derived(($page.props as unknown as StoreSharedProps).auth?.customer ?? null);
    let path = $derived($page.url.split('?')[0]);
</script>

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm">
    Lewati ke konten
</a>

<header class="border-b border-neutral-200 bg-white">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3">
        <span class="text-lg font-semibold tracking-tight text-neutral-900">Toko Fashion</span>
        <nav aria-label="Menu toko" class="flex items-center gap-1 text-sm font-medium">
            <Link href="/cart" aria-current={path === '/cart' ? 'page' : undefined}
                class="rounded-md px-3 py-2 text-neutral-700 hover:bg-neutral-100 aria-[current=page]:text-neutral-900 aria-[current=page]:underline">
                Keranjang
            </Link>
            {#if customer}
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
</header>

<div id="konten" class="mx-auto max-w-5xl px-4 py-8">
    {@render children()}
</div>
