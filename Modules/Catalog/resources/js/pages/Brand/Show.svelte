<script lang="ts">
    import Breadcrumb from '@/components/store/Breadcrumb.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import ListingView from '../../components/store/ListingView.svelte';
    import type { ListingFacets, ListingFilterValues, ProductPage } from '../../types';

    interface Props {
        brand: { name: string; slug: string; logo_url: string | null };
        filters: ListingFilterValues;
        facets: ListingFacets;
        products: ProductPage;
        price_group: string;
    }

    let { brand, filters, facets, products, price_group }: Props = $props();
</script>

<svelte:head>
    <title>{brand.name}{products.current_page > 1 ? ` · Halaman ${products.current_page}` : ''} · Velvet Muse</title>
    <meta name="description" content={`Produk ${brand.name}: ${products.total} produk dengan pilihan ukuran dan warna.`} />
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <Breadcrumb current={brand.name} />

        <header class="flex items-center gap-4">
            {#if brand.logo_url}
                <img src={brand.logo_url} alt="" class="h-14 w-auto max-w-40 object-contain" />
            {/if}
            <h1 class="text-headline-mobile text-on-surface sm:text-headline">{brand.name}</h1>
        </header>

        <ListingView basePath={`/b/${brand.slug}`} {filters} {facets} {products} priceGroup={price_group} />
    </main>
</StoreLayout>
