<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { formatRupiah } from '@/lib/money';
    import { discountPercent } from '../../lib/listing';
    import type { ProductCard } from '../../types';

    let { product }: { product: ProductCard } = $props();

    let onSale = $derived(product.compare_at_price !== null && product.compare_at_price > product.price);
</script>

<article class="group relative grid content-start gap-2">
    <div class="relative aspect-[4/5] overflow-hidden rounded-lg bg-neutral-100">
        {#if product.image}
            <img src={product.image.url} alt={product.image.alt} loading="lazy" decoding="async"
                class="h-full w-full object-cover transition-transform duration-300 ease-snappy group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100" />
        {:else}
            <div class="flex h-full items-center justify-center text-sm text-neutral-500">Belum ada foto</div>
        {/if}
        <div class="absolute top-2 left-2 flex flex-wrap gap-1">
            {#if !product.in_stock}
                <span class="rounded bg-neutral-900/85 px-1.5 py-0.5 text-xs font-medium text-white">Stok habis</span>
            {:else if onSale && product.compare_at_price}
                <span class="rounded bg-red-700 px-1.5 py-0.5 text-xs font-semibold text-white">-{discountPercent(product.price, product.compare_at_price)}%</span>
            {/if}
            {#each product.badges ?? [] as badge (badge)}
                <span class="rounded bg-white/90 px-1.5 py-0.5 text-xs font-medium text-neutral-900 ring-1 ring-neutral-900/10">{badge}</span>
            {/each}
        </div>
    </div>

    <h3 class="text-sm leading-snug text-neutral-900">
        <!-- Seluruh kartu bisa diklik lewat ::after; teks tautan tetap nama produk. -->
        <Link href={`/p/${product.slug}`} class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none group-has-[:focus-visible]:underline">
            {product.name}
        </Link>
    </h3>

    <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
        <span class="font-semibold text-neutral-900">{product.price_varies ? 'Mulai ' : ''}{formatRupiah(product.price)}</span>
        {#if onSale && product.compare_at_price}
            <span class="text-neutral-500 line-through"><span class="sr-only">Harga sebelumnya</span> {formatRupiah(product.compare_at_price)}</span>
        {/if}
    </p>

    {#if product.colors.length > 1}
        <p class="flex items-center gap-1">
            <span class="sr-only">Warna: {product.colors.map((c) => c.label).join(', ')}</span>
            {#each product.colors as color (color.label)}
                <span aria-hidden="true" title={color.label} class="h-3.5 w-3.5 rounded-full border border-neutral-300" style:background-color={color.hex_color ?? '#e5e5e5'}></span>
            {/each}
        </p>
    {/if}
</article>
