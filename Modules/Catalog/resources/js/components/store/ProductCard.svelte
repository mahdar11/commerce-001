<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { formatRupiah } from '@/lib/money';
    import { discountPercent } from '../../lib/listing';
    import type { ProductCard } from '../../types';

    let { product }: { product: ProductCard } = $props();

    let onSale = $derived(product.compare_at_price !== null && product.compare_at_price > product.price);
</script>

<article class="group relative flex h-full flex-col overflow-hidden rounded-card bg-surface-lowest shadow-rest transition-shadow duration-350 ease-card hover:shadow-lift has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-primary">
    <div class="relative aspect-[4/5] overflow-hidden bg-surface-container">
        {#if product.image}
            <img src={product.image.url} alt={product.image.alt} loading="lazy" decoding="async"
                class="h-full w-full object-cover transition-transform duration-350 ease-card group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100" />
        {:else}
            <div class="flex h-full items-center justify-center text-sm text-on-surface-variant">Belum ada foto</div>
        {/if}
        <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1 text-xs">
            {#if !product.in_stock}
                <span class="rounded-full bg-on-surface/85 px-2.5 py-1 text-white">Stok habis</span>
            {:else if onSale && product.compare_at_price}
                <span class="rounded-full bg-tertiary-container px-2.5 py-1 text-on-tertiary-container">-{discountPercent(product.price, product.compare_at_price)}%</span>
            {/if}
            {#each product.badges ?? [] as badge (badge)}
                <span class="rounded-full bg-white/95 px-2.5 py-1 text-tertiary">{badge}</span>
            {/each}
        </div>
    </div>

    <div class="grid content-start gap-2 p-3 sm:p-4">
        <h3 class="text-sm leading-snug text-pretty text-on-surface sm:text-base sm:leading-snug">
            <!-- Seluruh kartu bisa diklik lewat ::after; teks tautan tetap nama produk. -->
            <Link href={`/p/${product.slug}`} class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none">
                {product.name}
            </Link>
        </h3>

        <p class="flex flex-wrap items-baseline gap-x-2 font-figure text-[0.8125rem] tracking-normal">
            <span class="font-semibold text-primary">{product.price_varies ? 'Mulai ' : ''}{formatRupiah(product.price)}</span>
            {#if onSale && product.compare_at_price}
                <span class="text-on-surface-variant line-through"><span class="sr-only">Harga sebelumnya</span> {formatRupiah(product.compare_at_price)}</span>
            {/if}
        </p>

        {#if product.colors.length > 1}
            <p class="flex flex-wrap items-center gap-1.5">
                <span class="sr-only">Warna: {product.colors.map((c) => c.label).join(', ')}</span>
                {#each product.colors as color (color.label)}
                    <span aria-hidden="true" title={color.label} class="size-3.5 rounded-full border border-outline-variant" style:background-color={color.hex_color ?? '#e5e5e5'}></span>
                {/each}
            </p>
        {/if}
    </div>
</article>
