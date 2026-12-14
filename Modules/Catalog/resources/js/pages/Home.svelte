<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Landmark from '@lucide/svelte/icons/landmark';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import Wallet from '@lucide/svelte/icons/wallet';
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

    // Kelompok metode dari FSD §Payment. Bank dan e-wallet tertentu sengaja tidak disebut:
    // daftarnya mengikuti channel yang aktif di akun Xendit dan tampil di halaman pembayaran.
    // Kelas warna ditulis lengkap agar terpindai Tailwind. "e‑wallet" memakai tanda hubung tak terputus (U+2011).
    const paymentMethods = [
        {
            icon: Landmark,
            title: 'Virtual Account',
            description: 'Transfer lewat ATM, mobile banking, atau internet banking.',
            tone: 'from-sky-50 to-blue-100 text-blue-600 ring-blue-200/70',
        },
        {
            icon: QrCode,
            title: 'QRIS',
            description: 'Pindai dengan aplikasi bank atau e‑wallet apa pun.',
            tone: 'from-rose-50 to-red-100 text-red-600 ring-red-200/70',
        },
        {
            icon: Wallet,
            title: 'E-wallet',
            description: 'Bayar langsung dari saldo e‑wallet Anda.',
            tone: 'from-emerald-50 to-teal-100 text-teal-600 ring-teal-200/70',
        },
    ];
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

        <!-- Hanya produk yang benar-benar terjual (pesanan dibayar, 90 hari); tanpa penjualan, rak ini tidak tampil. -->
        {#if best_sellers.length > 0}
            <section aria-labelledby="judul-terlaris" class="grid gap-4">
                <div class="flex items-end justify-between gap-4">
                    <div class="grid gap-0.5">
                        <h2 id="judul-terlaris" class="text-lg font-semibold text-neutral-900">Terlaris</h2>
                        <p class="text-sm text-neutral-600">Paling banyak dibeli dalam 90 hari terakhir.</p>
                    </div>
                    <Link href="/search?sort=bestselling" class="shrink-0 text-sm text-neutral-700 underline underline-offset-2">
                        Lihat semua<span class="sr-only"> produk terlaris</span>
                    </Link>
                </div>
                <ProductGrid products={best_sellers} />
            </section>
        {/if}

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

        <!-- Latar gradasi sangat tipis; warna hanya di ikon agar tipografi tetap netral. -->
        <section aria-labelledby="judul-pembayaran"
            class="grid gap-5 rounded-2xl bg-linear-to-br from-sky-50 via-white to-emerald-50/70 p-6 ring-1 ring-neutral-200/80 sm:p-8">
            <div class="grid gap-1">
                <h2 id="judul-pembayaran" class="text-lg font-semibold text-neutral-900">Metode pembayaran</h2>
                <p class="max-w-xl text-sm text-pretty text-neutral-600">
                    Pembayaran diproses aman oleh <span translate="no">Xendit</span>. Pilihan bank dan e‑wallet tampil di halaman pembayaran.
                </p>
            </div>
            <ul class="grid gap-3 sm:grid-cols-3">
                {#each paymentMethods as method (method.title)}
                    <li class="flex items-start gap-3 rounded-xl bg-white/80 p-4 shadow-xs ring-1 ring-neutral-200/80">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-linear-to-br ring-1 ring-inset {method.tone}">
                            <method.icon class="size-5" strokeWidth={1.75} />
                        </span>
                        <div class="grid min-w-0 gap-0.5">
                            <h3 class="text-sm font-semibold text-neutral-900">{method.title}</h3>
                            <p class="text-sm text-pretty text-neutral-600">{method.description}</p>
                        </div>
                    </li>
                {/each}
            </ul>
        </section>
    </main>
</StoreLayout>
