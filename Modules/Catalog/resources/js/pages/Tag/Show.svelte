<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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
    <title>{tag.name}{products.current_page > 1 ? ` · Halaman ${products.current_page}` : ''} · Toko Fashion</title>
    <meta name="description" content={`Produk ${tag.name}: ${products.total} produk dengan pilihan ukuran dan warna.`} />
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <nav aria-label="Breadcrumb" class="text-sm text-neutral-600">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><Link href="/" class="hover:text-neutral-900 hover:underline">Beranda</Link></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-neutral-900">{tag.name}</li>
            </ol>
        </nav>

        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900">{tag.name}</h1>

        <ListingView basePath={`/t/${tag.slug}`} {filters} {facets} {products} priceGroup={price_group} />
    </main>
</StoreLayout>
