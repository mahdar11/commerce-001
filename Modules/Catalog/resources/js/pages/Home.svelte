<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import Landmark from '@lucide/svelte/icons/landmark';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import Wallet from '@lucide/svelte/icons/wallet';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import HomeBanners from '../components/store/HomeBanners.svelte';
    import ProductGrid from '../components/store/ProductGrid.svelte';
    import { shelfColumnClass, shelfColumns } from '../lib/shelf';
    import type { CategoryLink, ProductCard, StoreBanner, TagShelf } from '../types';

    interface Props {
        categories: CategoryLink[];
        new_arrivals: ProductCard[];
        best_sellers: ProductCard[];
        price_group: string;
        tag_shelves?: TagShelf[];
        banners?: StoreBanner[];
    }

    let { categories, new_arrivals, best_sellers, price_group, tag_shelves = [], banners = [] }: Props = $props();

    // Kelompok metode dari FSD §Payment. Bank dan e-wallet tertentu sengaja tidak disebut:
    // daftarnya mengikuti channel yang aktif di akun Xendit dan tampil di halaman pembayaran.
    // "e‑wallet" memakai tanda hubung tak terputus (U+2011).
    const paymentMethods = [
        {
            icon: Landmark,
            title: 'Virtual Account',
            description: 'Transfer lewat ATM, mobile banking, atau internet banking.',
        },
        {
            icon: QrCode,
            title: 'QRIS',
            description: 'Pindai dengan aplikasi bank atau e‑wallet apa pun.',
        },
        {
            icon: Wallet,
            title: 'E-wallet',
            description: 'Bayar langsung dari saldo e‑wallet Anda.',
        },
    ];
</script>

<svelte:head>
    <title>Velvet Muse · Busana muslim, pakaian, tas, dan sepatu</title>
    <meta name="description" content="Belanja gamis, mukena, kemeja, jaket, tas, sepatu, dan sandal. Pilih ukuran dan warna, bayar online, kirim JNE." />
</svelte:head>

{#snippet heading(id: string, title: string, all?: { href: string; of?: string }, note?: string)}
    <div class="flex items-end justify-between gap-4">
        <div class="grid gap-1">
            <h2 {id} class="font-display text-headline-mobile text-balance text-primary lg:text-headline">{title}</h2>
            {#if note}<p class="text-sm text-on-surface-variant">{note}</p>{/if}
        </div>
        {#if all}
            <Link href={all.href} class="shrink-0 py-1 text-sm text-primary underline decoration-accent underline-offset-4 hover:decoration-primary">
                Lihat semua{#if all.of}<span class="sr-only"> {all.of}</span>{/if}
            </Link>
        {/if}
    </div>
{/snippet}

<StoreLayout>
    <main class="grid grid-cols-1 gap-12 lg:gap-18">
        {#if banners.length > 0}
            <!-- min-w-0 dan grid-cols-1: tanpa ini kolom grid melar selebar semua banner yang bisa digeser. -->
            <div class="grid min-w-0 grid-cols-1 gap-3">
                <h1 class="sr-only">Busana untuk sehari-hari, ibadah, dan bepergian</h1>
                <HomeBanners {banners} />
                {#if price_group !== 'retail'}
                    <span class="justify-self-start rounded-full bg-tertiary-container px-3 py-1 text-xs text-on-tertiary-container">Harga reseller aktif</span>
                {/if}
            </div>
        {:else}
            <section aria-labelledby="sambutan" class="grid gap-5 rounded-card bg-accent-soft px-6 py-12 sm:px-12 sm:py-18">
                <h1 id="sambutan" class="max-w-2xl font-display text-display-mobile text-balance text-primary sm:text-display">
                    Busana untuk sehari-hari, ibadah, dan bepergian
                </h1>
                <p class="max-w-lg text-pretty text-on-surface-variant">
                    Pilih ukuran dan warna, bayar online, dan lacak paket JNE langsung dari akun Anda.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Link href="/search" class="rounded-full bg-primary px-6 py-3 text-sm text-on-primary hover:bg-primary-container active:scale-[0.98]">Lihat semua produk</Link>
                    {#if price_group !== 'retail'}
                        <span class="self-center rounded-full bg-tertiary-container px-3 py-1 text-xs text-on-tertiary-container">Harga reseller aktif</span>
                    {/if}
                </div>
            </section>
        {/if}

        {#if categories.length > 0}
            <section aria-labelledby="judul-kategori" class="grid min-w-0 grid-cols-1 gap-5">
                {@render heading('judul-kategori', 'Kategori')}
                <!-- Layar kecil: digeser menyamping. Layar lebar: kolom penuh, tidak ada kotak yang tersisa sendirian. -->
                <ul class="-mx-4 -my-4 flex gap-3 overflow-x-auto px-4 py-4 [scrollbar-width:none] sm:-mx-6 sm:gap-4 sm:px-6 lg:m-0 lg:grid lg:overflow-visible lg:p-0 [&::-webkit-scrollbar]:hidden {shelfColumnClass[shelfColumns(categories.length)]}">
                    {#each categories as category (category.slug)}
                        <li class="shrink-0 lg:shrink">
                            <Link href={`/c/${category.slug}`}
                                class="group flex h-full items-center justify-between gap-4 rounded-card bg-surface-lowest px-5 py-4 text-base whitespace-nowrap text-on-surface shadow-rest transition-shadow duration-150 ease-state hover:text-primary hover:shadow-lift lg:py-5 lg:whitespace-normal">
                                {category.name}
                                <ArrowRight class="size-4 shrink-0 text-accent transition-transform duration-150 ease-state group-hover:translate-x-1 motion-reduce:transition-none motion-reduce:group-hover:translate-x-0" strokeWidth={1.75} aria-hidden="true" />
                            </Link>
                        </li>
                    {/each}
                </ul>
            </section>
        {/if}

        {#each tag_shelves as shelf (shelf.tag.slug)}
            <section aria-labelledby={`rak-${shelf.tag.slug}`} class="grid min-w-0 grid-cols-1 gap-5">
                {@render heading(`rak-${shelf.tag.slug}`, shelf.tag.name, { href: `/t/${shelf.tag.slug}`, of: shelf.tag.name })}
                <ProductGrid products={shelf.products} shelf />
            </section>
        {/each}

        <!-- Hanya produk yang benar-benar terjual (pesanan dibayar, 90 hari); tanpa penjualan, rak ini tidak tampil. -->
        {#if best_sellers.length > 0}
            <section aria-labelledby="judul-terlaris" class="grid min-w-0 grid-cols-1 gap-5">
                {@render heading('judul-terlaris', 'Terlaris', { href: '/search?sort=bestselling', of: 'produk terlaris' }, 'Paling banyak dibeli dalam 90 hari terakhir.')}
                <ProductGrid products={best_sellers} shelf />
            </section>
        {/if}

        <section aria-labelledby="judul-terbaru" class="grid min-w-0 grid-cols-1 gap-5">
            {@render heading('judul-terbaru', 'Produk terbaru', { href: '/search' })}
            {#if new_arrivals.length > 0}
                <ProductGrid products={new_arrivals} shelf />
            {:else}
                <p class="text-sm text-on-surface-variant">Produk akan segera hadir.</p>
            {/if}
        </section>

        <section aria-labelledby="judul-pembayaran" class="grid gap-6 rounded-panel bg-accent-soft/60 p-6 sm:p-10">
            <div class="grid gap-2">
                <h2 id="judul-pembayaran" class="font-display text-headline-mobile text-primary">Metode pembayaran</h2>
                <p class="max-w-xl text-sm text-pretty text-on-surface-variant">
                    Pembayaran diproses aman oleh <span translate="no">Xendit</span>. Pilihan bank dan e‑wallet tampil di halaman pembayaran.
                </p>
            </div>
            <ul class="grid gap-4 md:grid-cols-3">
                {#each paymentMethods as method (method.title)}
                    <li class="flex items-start gap-4 rounded-card bg-surface-lowest p-5 shadow-rest">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-control bg-accent-soft text-tertiary">
                            <method.icon class="size-5" strokeWidth={1.75} />
                        </span>
                        <div class="grid min-w-0 gap-0.5">
                            <h3 class="text-base text-on-surface">{method.title}</h3>
                            <p class="text-sm text-pretty text-on-surface-variant">{method.description}</p>
                        </div>
                    </li>
                {/each}
            </ul>
        </section>
    </main>
</StoreLayout>
