<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import HomeBanners from '../components/store/HomeBanners.svelte';
    import ProductGrid from '../components/store/ProductGrid.svelte';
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
</script>

<svelte:head>
    <title>Toko Fashion · Busana muslim, pakaian, tas, dan sepatu</title>
    <meta name="description" content="Belanja gamis, mukena, kemeja, jaket, tas, sepatu, dan sandal. Pilih ukuran dan warna, bayar online, kirim JNE." />
</svelte:head>

<StoreLayout>
    <main class="grid gap-14">
        {#if banners.length > 0}
            <!-- min-w-0 dan grid-cols-1: tanpa ini kolom grid melar selebar semua banner yang bisa digeser. -->
            <div class="grid min-w-0 grid-cols-1 gap-3">
                <h1 class="sr-only">Busana untuk sehari-hari, ibadah, dan bepergian</h1>
                <HomeBanners {banners} />
                {#if price_group !== 'retail'}
                    <span class="justify-self-start rounded-full bg-neutral-100 px-3 py-1 text-xs font-medium text-neutral-900">Harga reseller aktif</span>
                {/if}
            </div>
        {:else}
            <section aria-labelledby="sambutan" class="grid gap-5 rounded-2xl bg-neutral-100 px-6 py-12 sm:px-10 sm:py-16">
                <h1 id="sambutan" class="max-w-xl text-3xl leading-tight font-semibold tracking-tight text-balance text-neutral-900 sm:text-4xl">
                    Busana untuk sehari-hari, ibadah, dan bepergian
                </h1>
                <p class="max-w-lg text-neutral-700 text-pretty">
                    Pilih ukuran dan warna, bayar online, dan lacak paket JNE langsung dari akun Anda.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Link href="/search" class="rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800">Lihat semua produk</Link>
                    {#if price_group !== 'retail'}
                        <span class="self-center rounded-full bg-white px-3 py-1 text-xs font-medium text-neutral-900">Harga reseller aktif</span>
                    {/if}
                </div>
            </section>
        {/if}

        {#if categories.length > 0}
            <section aria-labelledby="judul-kategori" class="grid gap-4">
                <h2 id="judul-kategori" class="text-lg font-semibold text-neutral-900">Kategori</h2>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    {#each categories as category (category.slug)}
                        <li>
                            <Link href={`/c/${category.slug}`}
                                class="flex h-full items-center justify-between rounded-lg border border-neutral-200 px-4 py-4 text-sm font-medium text-neutral-900 hover:border-neutral-900">
                                {category.name}<span aria-hidden="true" class="text-neutral-400">›</span>
                            </Link>
                        </li>
                    {/each}
                </ul>
            </section>
        {/if}

        {#each tag_shelves as shelf (shelf.tag.slug)}
            <section aria-labelledby={`rak-${shelf.tag.slug}`} class="grid gap-4">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id={`rak-${shelf.tag.slug}`} class="text-lg font-semibold text-neutral-900">{shelf.tag.name}</h2>
                    <Link href={`/t/${shelf.tag.slug}`} class="text-sm text-neutral-700 underline underline-offset-2">
                        Lihat semua<span class="sr-only"> {shelf.tag.name}</span>
                    </Link>
                </div>
                <ProductGrid products={shelf.products} />
            </section>
        {/each}

        <section aria-labelledby="judul-terbaru" class="grid gap-4">
            <div class="flex items-baseline justify-between gap-4">
                <h2 id="judul-terbaru" class="text-lg font-semibold text-neutral-900">Produk terbaru</h2>
                <Link href="/search" class="text-sm text-neutral-700 underline underline-offset-2">Lihat semua</Link>
            </div>
            {#if new_arrivals.length > 0}
                <ProductGrid products={new_arrivals} />
            {:else}
                <p class="text-sm text-neutral-600">Produk akan segera hadir.</p>
            {/if}
        </section>

        {#if best_sellers.length > 0}
            <section aria-labelledby="judul-terlaris" class="grid gap-4">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id="judul-terlaris" class="text-lg font-semibold text-neutral-900">Terlaris</h2>
                    <Link href="/search?sort=bestselling" class="text-sm text-neutral-700 underline underline-offset-2">Lihat semua</Link>
                </div>
                <ProductGrid products={best_sellers} />
            </section>
        {/if}
    </main>
</StoreLayout>
