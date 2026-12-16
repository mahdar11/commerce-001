<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import type { MenuCategory } from '@/types/store';
    import { filtersFromForm, genderOptions, listingQuery, sortOptions } from '../../lib/listing';
    import type { ListingFacets, ListingFilterValues, ProductPage } from '../../types';
    import Pagination from './Pagination.svelte';
    import SelectInput from '@/components/store/SelectInput.svelte';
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

<div class="grid gap-6 lg:grid-cols-[17rem_1fr] lg:gap-8">
    <div class="lg:hidden">
        <button type="button" onclick={() => (filtersOpen = !filtersOpen)} aria-expanded={filtersOpen} aria-controls="filter-form" class="btn-secondary">
            <SlidersHorizontal class="size-4" strokeWidth={1.75} aria-hidden="true" />
            Filter{activeCount > 0 ? ` (${activeCount})` : ''}
        </button>
    </div>

    <form bind:this={form} id="filter-form" method="get" action={basePath} {onchange} {onsubmit} aria-label="Filter produk"
        class="{filtersOpen ? 'grid' : 'hidden'} store-card content-start gap-6 self-start text-sm max-lg:animate-enter lg:grid">
        {#if filters.q}<input type="hidden" name="q" value={filters.q} />{/if}

        {#if categories.length > 0}
            <div class="grid gap-2">
                <label for="filter-category" class="font-semibold text-on-surface">Kategori</label>
                <SelectInput id="filter-category" name="category">
                    <option value="" selected={!filters.category}>Semua kategori</option>
                    {#each categories as parent (parent.slug)}
                        <option value={parent.slug} selected={filters.category === parent.slug}>{parent.name}</option>
                        {#each parent.children as child (child.slug)}
                            <option value={child.slug} selected={filters.category === child.slug}>— {child.name}</option>
                        {/each}
                    {/each}
                </SelectInput>
            </div>
        {/if}

        {#if showGender}
            <div class="grid gap-2">
                <label for="filter-gender" class="font-semibold text-on-surface">Untuk</label>
                <SelectInput id="filter-gender" name="gender">
                    <option value="" selected={!filters.gender}>Semua</option>
                    {#each genderOptions as option (option.value)}
                        <option value={option.value} selected={filters.gender === option.value}>{option.label}</option>
                    {/each}
                </SelectInput>
            </div>
        {/if}

        {#if facets.sizes.length > 0}
            <fieldset class="grid gap-2.5">
                <legend class="mb-3 font-semibold text-on-surface">Ukuran</legend>
                <div class="flex flex-wrap gap-1.5">
                    {#each facets.sizes as size (size.value)}
                        <label class="cursor-pointer">
                            <input type="checkbox" name="size[]" value={size.value} checked={filters.size.includes(size.value)} class="peer sr-only" />
                            <span class="flex h-10 min-w-10 items-center justify-center rounded-full border border-outline-variant px-2 text-on-surface transition-[color,background-color,border-color] duration-150 ease-snappy peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-focus-visible:ring-offset-2">
                                {size.label}
                            </span>
                        </label>
                    {/each}
                </div>
            </fieldset>
        {/if}

        {#if facets.colors.length > 0}
            <fieldset class="grid gap-2.5">
                <legend class="mb-3 font-semibold text-on-surface">Warna</legend>
                {#each facets.colors as color (color.value)}
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="checkbox" name="color[]" value={color.value} checked={filters.color.includes(color.value)} class="h-4 w-4 rounded border-outline" />
                        <span aria-hidden="true" class="h-4 w-4 rounded-full border border-outline-variant" style:background-color={color.hex_color ?? '#e5e5e5'}></span>
                        <span class="text-on-surface">{color.label}</span>
                    </label>
                {/each}
            </fieldset>
        {/if}

        <!-- Satu brand saja tidak perlu dipilih, kecuali sedang terpilih dan ingin dilepas. -->
        {#if facets.brands.length > 1 || (facets.brands.length > 0 && filters.brand.length > 0)}
            <fieldset class="grid gap-2.5">
                <legend class="mb-3 font-semibold text-on-surface">Brand</legend>
                <div class="grid max-h-56 gap-2 overflow-y-auto">
                    {#each facets.brands as brand (brand.value)}
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="checkbox" name="brand[]" value={brand.value} checked={filters.brand.includes(brand.value)} class="h-4 w-4 rounded border-outline" />
                            <span class="text-on-surface">{brand.label}</span>
                        </label>
                    {/each}
                </div>
            </fieldset>
        {/if}

        <fieldset class="grid gap-2">
            <legend class="mb-3 font-semibold text-on-surface">Harga (Rp)</legend>
            <div class="grid grid-cols-2 gap-3">
                <label class="grid gap-1">
                    <span class="text-on-surface-variant">Minimal</span>
                    <input type="number" name="min_price" inputmode="numeric" min="0" step="1000" value={filters.min_price ?? ''} class="w-full rounded-control border border-outline-variant px-3 py-2" />
                </label>
                <label class="grid gap-1">
                    <span class="text-on-surface-variant">Maksimal</span>
                    <input type="number" name="max_price" inputmode="numeric" min="0" step="1000" value={filters.max_price ?? ''} class="w-full rounded-control border border-outline-variant px-3 py-2" />
                </label>
            </div>
            <button type="submit" class="btn-secondary mt-1 w-full">Terapkan</button>
            {#if priceGroup !== 'retail'}
                <p class="text-xs text-on-surface-variant">Filter harga memakai harga retail.</p>
            {/if}
        </fieldset>

        <label class="flex cursor-pointer items-center gap-2">
            <input type="checkbox" name="in_stock" value="1" checked={filters.in_stock} class="h-4 w-4 rounded border-outline" />
            <span class="text-on-surface">Hanya yang tersedia</span>
        </label>

        {#if activeCount > 0}
            <Link href={resetHref} class="justify-self-start text-on-surface-variant underline underline-offset-2">Hapus semua filter</Link>
        {/if}
    </form>

    <section aria-labelledby="hasil" class="grid content-start gap-6" aria-busy={busy}>
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p id="hasil" class="text-on-surface-variant" aria-live="polite">
                {products.total} produk
                {#if priceGroup !== 'retail'}
                    <span class="ml-2 rounded-full bg-primary-tint px-2.5 py-0.5 text-xs font-medium text-primary">Harga reseller</span>
                {/if}
            </p>
            <label class="flex items-center gap-3">
                <span class="text-on-surface-variant">Urutkan</span>
                <!-- Di luar <form> secara tampilan, jadi perubahan tidak sampai ke onchange form. -->
                <SelectInput class="w-48" name="sort" form="filter-form" onchange={() => form && apply(form)}>
                    {#each sortOptions(Boolean(filters.q)) as option (option.value)}
                        <option value={option.value} selected={filters.sort === option.value}>{option.label}</option>
                    {/each}
                </SelectInput>
            </label>
        </div>

        {#if products.data.length > 0}
            <div class="transition-opacity duration-150 ease-snappy {busy ? 'opacity-60' : ''}">
                <ProductGrid products={products.data} />
            </div>
            <Pagination {basePath} {filters} current={products.current_page} last={products.last_page} />
        {:else}
            <div class="grid justify-items-start gap-3 rounded-card border border-dashed border-outline-variant px-6 py-10 text-sm">
                <p class="font-medium text-on-surface">Tidak ada produk yang cocok.</p>
                <p class="text-on-surface-variant">Coba kata lain atau kurangi filter.</p>
                {#if activeCount > 0}
                    <Link href={resetHref} class="text-on-surface underline underline-offset-2">Hapus semua filter</Link>
                {/if}
            </div>
        {/if}
    </section>
</div>
