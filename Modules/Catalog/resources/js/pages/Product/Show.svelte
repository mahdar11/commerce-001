<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Minus from '@lucide/svelte/icons/minus';
    import Plus from '@lucide/svelte/icons/plus';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { apiRequest, firstError } from '@/lib/api';
    import { countCart } from '@/lib/cartCount.svelte';
    import { formatRupiah } from '@/lib/money';
    import WishlistToggle from '../../components/store/WishlistToggle.svelte';
    import {
        findVariant,
        galleryFor,
        initialSelection,
        valueState,
        type PickerImage,
        type PickerOption,
        type Selection,
    } from '../../lib/variantPicker';

    interface Variant {
        id: number;
        sku: string;
        label: string;
        value_ids: number[];
        price: number;
        compare_at_price: number | null;
        available: number;
        tiers: { min_qty: number; price: number }[];
    }

    interface Props {
        product: { name: string; slug: string; brand?: { name: string; slug: string } | null; tags?: { name: string; slug: string }[] };
        price_group: string;
        max_qty: number;
        variants: Variant[];
        options: PickerOption[];
        images: PickerImage[];
        size_chart: { name: string; unit: string; columns: string[]; rows: string[][] } | null;
        /** null untuk tamu. */
        wishlisted?: boolean | null;
    }

    let { product, price_group, max_qty, variants, options, images, size_chart, wishlisted = null }: Props = $props();

    // Pilihan awal diambil sekali dari props; selanjutnya milik pembeli.
    // svelte-ignore state_referenced_locally
    let selection = $state<Selection>(initialSelection(options));
    let qty = $state(1);
    const stepClass = 'grid size-11 shrink-0 place-items-center rounded-full text-primary hover:bg-primary-soft focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary disabled:text-outline-variant disabled:hover:bg-transparent';
    let activeImage = $state(0);
    let busy = $state(false);
    let added = $state(false);
    let error = $state<string | null>(null);

    let variant = $derived(findVariant(variants, options, selection));
    let gallery = $derived(galleryFor(images, variants, options, selection));
    let shownImage = $derived(gallery[Math.min(activeImage, gallery.length - 1)] ?? null);
    let lowestPrice = $derived(Math.min(...variants.map((v) => v.price)));
    let priceVaries = $derived(variants.some((v) => v.price !== lowestPrice));
    let maxQty = $derived(variant ? Math.max(1, Math.min(max_qty, variant.available)) : max_qty);
    let missing = $derived(options.filter((option) => (selection[option.code] ?? null) === null).map((option) => option.name.toLowerCase()));
    let isReseller = $derived(price_group !== 'retail');

    function choose(code: string, valueId: number) {
        selection = { ...selection, [code]: valueId };
        activeImage = 0;
        added = false;
        error = null;
        qty = Math.min(qty, Math.max(1, variant?.available ?? 1));
    }

    function selectedLabel(option: PickerOption): string | null {
        return option.values.find((value) => value.id === selection[option.code])?.label ?? null;
    }

    function discount(price: number, compareAt: number): number {
        return Math.round(((compareAt - price) / compareAt) * 100);
    }

    async function addToCart() {
        if (!variant || busy) {
            return;
        }
        busy = true;
        added = false;
        error = null;
        const result = await apiRequest('POST', '/api/v1/cart/items', { variant_id: variant.id, qty });
        busy = false;
        if (result.ok) {
            added = true;
            countCart(result.data);
        } else {
            error = result.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.' : firstError(result.data);
        }
    }
</script>

<svelte:head>
    <title>{product.name}</title>
</svelte:head>

<StoreLayout>
    <main class="grid gap-8 md:grid-cols-2">
        <section aria-label="Foto produk" class="grid content-start gap-3">
            <div class="aspect-[4/5] overflow-hidden rounded-card bg-surface-container">
                {#if shownImage}
                    <!-- Foto baru memudar masuk saat thumbnail atau warna diganti. -->
                    {#key shownImage.url}
                        <img src={shownImage.url} alt={shownImage.alt} fetchpriority="high" class="h-full w-full animate-fade object-cover" />
                    {/key}
                {:else}
                    <div class="flex h-full items-center justify-center text-sm text-on-surface-variant">Belum ada foto</div>
                {/if}
            </div>
            {#if gallery.length > 1}
                <ul class="flex flex-wrap gap-2">
                    {#each gallery as image, index (image.url)}
                        <li>
                            <button type="button" onclick={() => (activeImage = index)} aria-current={index === activeImage ? 'true' : undefined}
                                class="block h-20 w-16 overflow-hidden rounded-control border-2 {index === activeImage ? 'border-primary' : 'border-transparent'}">
                                <img src={image.thumb_url} alt="" loading="lazy" class="h-full w-full object-cover" />
                                <span class="sr-only">Lihat foto {index + 1}: {image.alt}</span>
                            </button>
                        </li>
                    {/each}
                </ul>
            {/if}
        </section>

        <section class="grid content-start gap-6">
            <header class="grid gap-2">
                {#if product.brand}
                    <Link href={`/b/${product.brand.slug}`} class="justify-self-start text-sm font-medium tracking-wide text-on-surface-variant uppercase hover:text-primary hover:underline">
                        {product.brand.name}
                    </Link>
                {/if}
                <h1 class="text-headline-mobile text-on-surface sm:text-headline">{product.name}</h1>
                <div class="flex flex-wrap items-baseline gap-2">
                    {#if variant}
                        <p class="text-2xl font-semibold text-on-surface">{formatRupiah(variant.price)}</p>
                        {#if variant.compare_at_price && variant.compare_at_price > variant.price}
                            <p class="text-on-surface-variant line-through"><span class="sr-only">Harga sebelumnya</span> {formatRupiah(variant.compare_at_price)}</p>
                            <span class="rounded bg-red-50 px-1.5 py-0.5 text-xs font-semibold text-red-700">-{discount(variant.price, variant.compare_at_price)}%</span>
                        {/if}
                    {:else if variants.length > 0}
                        <p class="text-2xl font-semibold text-on-surface">{priceVaries ? 'Mulai ' : ''}{formatRupiah(lowestPrice)}</p>
                    {/if}
                    {#if isReseller}
                        <span class="rounded-full bg-primary-tint px-2.5 py-0.5 text-xs font-medium text-primary">Harga reseller</span>
                    {/if}
                </div>
            </header>

            {#if product.tags && product.tags.length > 0}
                <nav aria-label="Tag produk">
                    <ul class="flex flex-wrap gap-2 text-sm">
                        {#each product.tags as tag (tag.slug)}
                            <li>
                                <Link href={`/t/${tag.slug}`} class="block rounded-full border border-outline-variant px-3 py-1 text-on-surface-variant hover:border-primary hover:text-primary">{tag.name}</Link>
                            </li>
                        {/each}
                    </ul>
                </nav>
            {/if}

            {#if variants.length === 0}
                <p class="rounded-control bg-surface-container px-4 py-3 text-sm text-on-surface-variant">Produk ini sedang tidak tersedia.</p>
            {:else}
                {#each options as option (option.code)}
                    <fieldset class="grid gap-2">
                        <legend class="mb-2.5 text-sm font-medium text-on-surface">
                            {option.name}{#if selectedLabel(option)}: <span class="font-normal">{selectedLabel(option)}</span>{/if}
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            {#each option.values as value (value.id)}
                                {@const state = valueState(variants, selection, option.code, value.id)}
                                <label class="cursor-pointer has-[:disabled]:cursor-not-allowed">
                                    <input type="radio" class="peer sr-only" name="option-{option.code}" value={value.id}
                                        checked={selection[option.code] === value.id}
                                        disabled={state === 'unavailable'}
                                        onchange={() => choose(option.code, value.id)} />
                                    <span class="flex min-w-11 items-center justify-center gap-2 rounded-control border px-3 py-2 text-sm
                                        transition-[color,border-color,box-shadow] duration-150 ease-snappy
                                        border-outline-variant text-on-surface peer-checked:border-primary peer-checked:ring-1 peer-checked:ring-primary
                                        peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary
                                        peer-disabled:border-dashed peer-disabled:text-outline
                                        {state === 'sold_out' ? 'text-on-surface-variant line-through' : ''}">
                                        {#if value.hex_color}
                                            <span aria-hidden="true" class="h-4 w-4 rounded-full border border-outline-variant" style="background-color: {value.hex_color}"></span>
                                        {/if}
                                        {value.label}
                                        {#if state === 'sold_out'}<span class="sr-only">(habis)</span>{/if}
                                        {#if state === 'unavailable'}<span class="sr-only">(tidak tersedia)</span>{/if}
                                    </span>
                                </label>
                            {/each}
                        </div>
                    </fieldset>
                {/each}

                <p class="text-sm" aria-live="polite">
                    {#if !variant}
                        <span class="text-on-surface-variant">Pilih {missing.join(' dan ')} dulu.</span>
                    {:else if variant.available === 0}
                        <span class="font-medium text-red-700">Stok habis</span>
                    {:else if variant.available <= 3}
                        <span class="font-medium text-amber-700">Sisa {variant.available}</span>
                    {:else}
                        <span class="text-on-surface-variant">Stok tersedia</span>
                    {/if}
                </p>

                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-2 text-sm">
                        <label for="jumlah" class="font-medium text-on-surface">Jumlah</label>
                        <div class="flex h-11 items-center rounded-full border border-outline-variant bg-surface-lowest focus-within:border-primary">
                            <button type="button" aria-label="Kurangi jumlah" onclick={() => (qty = Math.max(1, qty - 1))} disabled={qty <= 1} class={stepClass}>
                                <Minus class="size-4" strokeWidth={1.75} aria-hidden="true" />
                            </button>
                            <input id="jumlah" type="number" inputmode="numeric" min="1" max={maxQty} bind:value={qty}
                                class="w-10 bg-transparent text-center font-medium tabular-nums focus:outline-none" />
                            <button type="button" aria-label="Tambah jumlah" onclick={() => (qty = Math.min(maxQty, qty + 1))} disabled={qty >= maxQty} class={stepClass}>
                                <Plus class="size-4" strokeWidth={1.75} aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                    <button type="button" onclick={addToCart} disabled={!variant || variant.available === 0 || busy || qty < 1 || qty > maxQty} class="btn-primary">
                        {busy ? 'Menambahkan…' : 'Tambah ke keranjang'}
                    </button>
                </div>

                <WishlistToggle slug={product.slug} saved={wishlisted} />

                <div aria-live="polite">
                    {#if added}
                        <p class="flex animate-enter flex-wrap items-center gap-3 rounded-control bg-success-soft px-4 py-3 text-sm text-success">
                            Ditambahkan ke keranjang.
                            <Link href="/cart" class="font-medium underline underline-offset-2">Lihat keranjang</Link>
                        </p>
                    {/if}
                    {#if error}
                        <p role="alert" class="animate-enter rounded-control bg-red-50 px-4 py-3 text-sm text-red-800">{error}</p>
                    {/if}
                </div>

                {#if isReseller && variant && variant.tiers.length > 0}
                    <section class="grid gap-2">
                        <h2 class="text-sm font-semibold text-on-surface">Harga reseller per jumlah</h2>
                        <p class="text-xs text-on-surface-variant">Jumlah dihitung gabungan semua ukuran dan warna produk ini di keranjang.</p>
                        <table class="w-full max-w-xs text-sm">
                            <thead>
                                <tr class="border-b border-surface-container text-left text-on-surface-variant">
                                    <th scope="col" class="py-1 font-medium">Jumlah</th>
                                    <th scope="col" class="py-1 font-medium">Harga satuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each variant.tiers as tier (tier.min_qty)}
                                    <tr class="border-b border-surface-container">
                                        <td class="py-1">≥ {tier.min_qty} pcs</td>
                                        <td class="py-1">{formatRupiah(tier.price)}</td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </section>
                {/if}
            {/if}

            {#if size_chart}
                <section class="grid gap-2">
                    <h2 class="text-sm font-semibold text-on-surface">Size chart <span class="font-normal text-on-surface-variant">({size_chart.unit})</span></h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-surface-container text-left text-on-surface-variant">
                                    {#each size_chart.columns as column (column)}
                                        <th scope="col" class="px-2 py-1 font-medium">{column}</th>
                                    {/each}
                                </tr>
                            </thead>
                            <tbody>
                                {#each size_chart.rows as row, index (index)}
                                    <tr class="border-b border-surface-container">
                                        {#each row as cell, cellIndex (cellIndex)}
                                            {#if cellIndex === 0}
                                                <th scope="row" class="px-2 py-1 text-left font-medium">{cell}</th>
                                            {:else}
                                                <td class="px-2 py-1">{cell}</td>
                                            {/if}
                                        {/each}
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                </section>
            {/if}
        </section>
    </main>
</StoreLayout>
