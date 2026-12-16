<script lang="ts">
    import Breadcrumb from '@/components/store/Breadcrumb.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import ListingView from '../../components/store/ListingView.svelte';
    import type { ListingFacets, ListingFilterValues, ProductPage } from '../../types';

    interface Props {
        tag: { name: string; slug: string };
        filters: ListingFilterValues;
        facets: ListingFacets;
        products: ProductPage;
        price_group: string;
    }

    let { tag, filters, facets, products, price_group }: Props = $props();
</script>

<svelte:head>
    <title>{tag.name}{products.current_page > 1 ? ` · Halaman ${products.current_page}` : ''} · Velvet Muse</title>
    <meta name="description" content={`Produk ${tag.name}: ${products.total} produk dengan pilihan ukuran dan warna.`} />
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <Breadcrumb current={tag.name} />

        <h1 class="text-headline-mobile text-on-surface sm:text-headline">{tag.name}</h1>

        <ListingView basePath={`/t/${tag.slug}`} {filters} {facets} {products} priceGroup={price_group} />
    </main>
</StoreLayout>
