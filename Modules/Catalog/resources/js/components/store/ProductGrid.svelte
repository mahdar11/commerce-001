<script lang="ts">
    import { shelfColumnClass, shelfColumns } from '../../lib/shelf';
    import type { ProductCard as Card } from '../../types';
    import ProductCard from './ProductCard.svelte';

    interface Props {
        products: Card[];
        /** Rak beranda: digeser menyamping di layar kecil, kolom penuh tanpa kartu tersisa di layar lebar. */
        shelf?: boolean;
    }

    let { products, shelf = false }: Props = $props();
</script>

{#if shelf}
    <!-- Margin negatif: kartu bergeser sampai tepi layar, dan bayangannya tidak terpotong. -->
    <ul class="-mx-4 -my-4 flex snap-x scroll-px-4 gap-4 overflow-x-auto px-4 py-4 [scrollbar-width:none] sm:-mx-6 sm:scroll-px-6 sm:gap-6 sm:px-6 lg:m-0 lg:grid lg:overflow-visible lg:p-0 [&::-webkit-scrollbar]:hidden {shelfColumnClass[shelfColumns(products.length)]}">
        {#each products as product (product.slug)}
            <li class="w-[44%] shrink-0 snap-start sm:w-[30%] lg:w-auto"><ProductCard {product} /></li>
        {/each}
    </ul>
{:else}
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
        {#each products as product (product.slug)}
            <li><ProductCard {product} /></li>
        {/each}
    </ul>
{/if}
