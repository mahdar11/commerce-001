<script lang="ts">
    import type { ProductCard as Card } from '../../types';
    import ProductCard from './ProductCard.svelte';

    let { products }: { products: Card[] } = $props();
</script>

<ul class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
    {#each products as product (product.slug)}
        <li><ProductCard {product} /></li>
    {/each}
</ul>
