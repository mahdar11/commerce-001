<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { apiRequest, firstError } from '@/lib/api';
    import { confirmDialog } from '@/lib/dialog';
    import ProductCard from '../../components/store/ProductCard.svelte';
    import type { ProductCard as Card } from '../../types';

    interface Props {
        products: Card[];
        price_group: string;
        limit: number;
    }

    let { products, price_group, limit }: Props = $props();

    // Daftar awal dari server; kartu yang dihapus langsung hilang tanpa memuat ulang halaman.
    // svelte-ignore state_referenced_locally
    let items = $state<Card[]>(products);
    let removing = $state<string | null>(null);
    let error = $state<string | null>(null);
    let notice = $state<string | null>(null);

    async function remove(card: Card) {
        if (!(await confirmDialog({ title: `Hapus ${card.name} dari wishlist?`, confirmText: 'Hapus dari wishlist', danger: true }))) {
            return;
        }
        removing = card.slug;
        error = null;
        notice = null;
        const result = await apiRequest('DELETE', `/api/v1/wishlist/${encodeURIComponent(card.slug)}`);
        removing = null;
        if (result.ok) {
            items = items.filter((item) => item.slug !== card.slug);
            notice = `${card.name} dihapus dari wishlist.`;
            return;
        }
        error = result.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.' : firstError(result.data);
    }
</script>

<svelte:head>
    <title>Wishlist</title>
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <header class="grid gap-1">
            <h1 class="text-2xl font-semibold text-neutral-900">Wishlist</h1>
            <p class="text-sm text-neutral-600">
                {items.length} produk tersimpan (maks. {limit}).
                {#if price_group !== 'retail'}Harga yang tampil adalah harga reseller untuk 1 potong.{/if}
            </p>
        </header>

        <div aria-live="polite">
            {#if notice}<p class="animate-enter rounded-md bg-neutral-100 px-3 py-2 text-sm text-neutral-800">{notice}</p>{/if}
            {#if error}<p role="alert" class="animate-enter rounded-md bg-red-50 px-3 py-2 text-sm text-red-800">{error}</p>{/if}
        </div>

        {#if items.length === 0}
            <section class="grid justify-items-start gap-3 rounded-lg border border-neutral-200 bg-white p-6 text-sm">
                <p class="text-neutral-900">Belum ada produk tersimpan.</p>
                <p class="text-neutral-600">Tekan tombol <strong>Wishlist</strong> di halaman produk untuk menyimpannya di sini.</p>
                <Link href="/" class="font-medium text-neutral-900 underline underline-offset-2">Lihat produk</Link>
            </section>
        {:else}
            <ul class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
                {#each items as card (card.slug)}
                    <li class="grid content-start gap-2">
                        <ProductCard product={card} />
                        <!-- relative z-10: di atas tautan kartu (::after) agar tombol tetap bisa ditekan. -->
                        <button type="button" onclick={() => remove(card)} disabled={removing !== null}
                            aria-label={`Hapus ${card.name} dari wishlist`}
                            class="relative z-10 justify-self-start text-sm font-medium text-neutral-700 underline underline-offset-2 hover:text-neutral-900 disabled:opacity-50">
                            {removing === card.slug ? 'Menghapus…' : 'Hapus'}
                        </button>
                    </li>
                {/each}
            </ul>
        {/if}
    </main>
</StoreLayout>
