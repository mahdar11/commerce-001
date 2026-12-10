<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import type { StoreSharedProps } from '@/types/store';
    import ListingView from '../../components/store/ListingView.svelte';
    import type { ListingFacets, ListingFilterValues, ProductPage } from '../../types';

    interface Props {
        filters: ListingFilterValues;
        facets: ListingFacets;
        products: ProductPage;
        price_group: string;
    }

    let { filters, facets, products, price_group }: Props = $props();

    let categories = $derived(($page.props as unknown as StoreSharedProps).store?.categories ?? []);
    let heading = $derived(filters.q ? `Hasil pencarian “${filters.q}”` : 'Semua produk');
</script>

<svelte:head>
    <title>{heading} · Toko Fashion</title>
    {#if filters.q}
        <!-- Halaman hasil pencarian tidak perlu diindeks; daftar kategori yang diindeks. -->
        <meta name="robots" content="noindex, follow" />
    {/if}
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900">{heading}</h1>
        <ListingView basePath="/search" {filters} {facets} {products} priceGroup={price_group} {categories} showGender />
    </main>
</StoreLayout>
