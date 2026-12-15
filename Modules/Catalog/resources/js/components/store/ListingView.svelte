<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import type { MenuCategory } from '@/types/store';
    import { filtersFromForm, genderOptions, listingQuery, sortOptions } from '../../lib/listing';
    import type { ListingFacets, ListingFilterValues, ProductPage } from '../../types';
    import Pagination from './Pagination.svelte';
    import ProductGrid from './ProductGrid.svelte';

    interface Props {
        basePath: string;
        filters: ListingFilterValues;
        facets: ListingFacets;
        products: ProductPage;
        priceGroup: string;
        /** Hanya di halaman pencarian: kategori dan gender bisa dipilih. */
        categories?: MenuCategory[];
        showGender?: boolean;
    }

    let { basePath, filters, facets, products, priceGroup, categories = [], showGender = false }: Props = $props();

    let form = $state<HTMLFormElement>();
    let filtersOpen = $state(false);
    let busy = $state(false);

    let activeCount = $derived(
        filters.size.length + filters.color.length + filters.brand.length + (filters.min_price !== null || filters.max_price !== null ? 1 : 0)
            + (filters.in_stock ? 1 : 0) + (showGender && filters.gender ? 1 : 0) + (categories.length > 0 && filters.category ? 1 : 0),
    );
    let resetHref = $derived(`${basePath}${listingQuery({ q: filters.q, category: null, gender: null, min_price: null, max_price: null, size: [], color: [], brand: [], in_stock: false, sort: filters.q ? 'relevance' : 'newest' })}`);

    // Form tetap bekerja tanpa JavaScript (GET biasa); dengan JavaScript, setiap perubahan langsung diterapkan.
    function apply(form: HTMLFormElement) {
        const next = filtersFromForm(new FormData(form), filters);
        router.get(`${basePath}${listingQuery(next)}`, {}, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
        });
    }

    function onchange(event: Event) {
        const target = event.target as HTMLInputElement;
        // Harga diterapkan lewat tombol atau Enter, bukan setiap kali kolom ditinggalkan.
        if (target.name === 'min_price' || target.name === 'max_price') {
            return;
        }
        apply(event.currentTarget as HTMLFormElement);
    }

    function onsubmit(event: SubmitEvent) {
        event.preventDefault();
        apply(event.currentTarget as HTMLFormElement);
    }
</script>

<div class="grid gap-6 lg:grid-cols-[14rem_1fr] lg:gap-10">
    <div class="lg:hidden">
        <button type="button" onclick={() => (filtersOpen = !filtersOpen)} aria-expanded={filtersOpen} aria-controls="filter-form"
            class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-100">
            Filter{activeCount > 0 ? ` (${activeCount})` : ''}
        </button>
    </div>

    <form bind:this={form} id="filter-form" method="get" action={basePath} {onchange} {onsubmit} aria-label="Filter produk"
        class="{filtersOpen ? 'grid' : 'hidden'} content-start gap-6 text-sm max-lg:animate-enter lg:grid">
        {#if filters.q}<input type="hidden" name="q" value={filters.q} />{/if}

        {#if categories.length > 0}
            <div class="grid gap-1.5">
                <label for="filter-category" class="font-medium text-neutral-900">Kategori</label>
                <select id="filter-category" name="category" class="rounded-md border border-neutral-300 px-2 py-2">
                    <option value="" selected={!filters.category}>Semua kategori</option>
                    {#each categories as parent (parent.slug)}
                        <option value={parent.slug} selected={filters.category === parent.slug}>{parent.name}</option>
                        {#each parent.children as child (child.slug)}
                            <option value={child.slug} selected={filters.category === child.slug}>— {child.name}</option>
                        {/each}
                    {/each}
                </select>
            </div>
        {/if}

        {#if showGender}
            <div class="grid gap-1.5">
                <label for="filter-gender" class="font-medium text-neutral-900">Untuk</label>
                <select id="filter-gender" name="gender" class="rounded-md border border-neutral-300 px-2 py-2">
                    <option value="" selected={!filters.gender}>Semua</option>
                    {#each genderOptions as option (option.value)}
                        <option value={option.value} selected={filters.gender === option.value}>{option.label}</option>
                    {/each}
                </select>
            </div>
        {/if}

        {#if facets.sizes.length > 0}
            <fieldset class="grid gap-2">
                <legend class="mb-2 font-medium text-neutral-900">Ukuran</legend>
                <div class="flex flex-wrap gap-1.5">
                    {#each facets.sizes as size (size.value)}
                        <label class="cursor-pointer">
                            <input type="checkbox" name="size[]" value={size.value} checked={filters.size.includes(size.value)} class="peer sr-only" />
                            <span class="flex h-9 min-w-9 items-center justify-center rounded-md border border-neutral-300 px-2 text-neutral-800 transition-[color,background-color,border-color] duration-150 ease-snappy peer-checked:border-neutral-900 peer-checked:bg-neutral-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-neutral-900 peer-focus-visible:ring-offset-2">
                                {size.label}
                            </span>
                        </label>
                    {/each}
                </div>
            </fieldset>
        {/if}

        {#if facets.colors.length > 0}
            <fieldset class="grid gap-2">
                <legend class="mb-2 font-medium text-neutral-900">Warna</legend>
                {#each facets.colors as color (color.value)}
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="checkbox" name="color[]" value={color.value} checked={filters.color.includes(color.value)} class="h-4 w-4 rounded border-neutral-400" />
                        <span aria-hidden="true" class="h-4 w-4 rounded-full border border-neutral-300" style:background-color={color.hex_color ?? '#e5e5e5'}></span>
                        <span class="text-neutral-800">{color.label}</span>
                    </label>
                {/each}
            </fieldset>
        {/if}

        <!-- Satu brand saja tidak perlu dipilih, kecuali sedang terpilih dan ingin dilepas. -->
        {#if facets.brands.length > 1 || (facets.brands.length > 0 && filters.brand.length > 0)}
            <fieldset class="grid gap-2">
                <legend class="mb-2 font-medium text-neutral-900">Brand</legend>
                <div class="grid max-h-56 gap-2 overflow-y-auto">
                    {#each facets.brands as brand (brand.value)}
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="checkbox" name="brand[]" value={brand.value} checked={filters.brand.includes(brand.value)} class="h-4 w-4 rounded border-neutral-400" />
                            <span class="text-neutral-800">{brand.label}</span>
                        </label>
                    {/each}
                </div>
            </fieldset>
        {/if}

        <fieldset class="grid gap-2">
            <legend class="mb-2 font-medium text-neutral-900">Harga (Rp)</legend>
            <div class="grid grid-cols-2 gap-2">
                <label class="grid gap-1">
                    <span class="text-neutral-600">Minimal</span>
                    <input type="number" name="min_price" inputmode="numeric" min="0" step="1000" value={filters.min_price ?? ''} class="w-full rounded-md border border-neutral-300 px-2 py-1.5" />
                </label>
                <label class="grid gap-1">
                    <span class="text-neutral-600">Maksimal</span>
                    <input type="number" name="max_price" inputmode="numeric" min="0" step="1000" value={filters.max_price ?? ''} class="w-full rounded-md border border-neutral-300 px-2 py-1.5" />
                </label>
            </div>
            <button type="submit" class="justify-self-start rounded-md border border-neutral-300 px-3 py-1.5 font-medium text-neutral-800 hover:bg-neutral-100">Terapkan</button>
            {#if priceGroup !== 'retail'}
                <p class="text-xs text-neutral-600">Filter harga memakai harga retail.</p>
            {/if}
        </fieldset>

        <label class="flex cursor-pointer items-center gap-2">
            <input type="checkbox" name="in_stock" value="1" checked={filters.in_stock} class="h-4 w-4 rounded border-neutral-400" />
            <span class="text-neutral-800">Hanya yang tersedia</span>
        </label>

        {#if activeCount > 0}
            <Link href={resetHref} class="justify-self-start text-neutral-700 underline underline-offset-2">Hapus semua filter</Link>
        {/if}
    </form>

    <section aria-labelledby="hasil" class="grid content-start gap-6" aria-busy={busy}>
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p id="hasil" class="text-neutral-700" aria-live="polite">
                {products.total} produk
                {#if priceGroup !== 'retail'}
                    <span class="ml-2 rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">Harga reseller</span>
                {/if}
            </p>
            <label class="flex items-center gap-2">
                <span class="text-neutral-600">Urutkan</span>
                <!-- Di luar <form> secara tampilan, jadi perubahan tidak sampai ke onchange form. -->
                <select name="sort" form="filter-form" onchange={() => form && apply(form)} class="rounded-md border border-neutral-300 px-2 py-1.5">
                    {#each sortOptions(Boolean(filters.q)) as option (option.value)}
                        <option value={option.value} selected={filters.sort === option.value}>{option.label}</option>
                    {/each}
                </select>
            </label>
        </div>

        {#if products.data.length > 0}
            <div class="transition-opacity duration-150 ease-snappy {busy ? 'opacity-60' : ''}">
                <ProductGrid products={products.data} />
            </div>
            <Pagination {basePath} {filters} current={products.current_page} last={products.last_page} />
        {:else}
            <div class="grid justify-items-start gap-3 rounded-lg border border-dashed border-neutral-300 px-6 py-10 text-sm">
                <p class="font-medium text-neutral-900">Tidak ada produk yang cocok.</p>
                <p class="text-neutral-600">Coba kata lain atau kurangi filter.</p>
                {#if activeCount > 0}
                    <Link href={resetHref} class="text-neutral-800 underline underline-offset-2">Hapus semua filter</Link>
                {/if}
            </div>
        {/if}
    </section>
</div>
