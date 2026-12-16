<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Breadcrumb from '@/components/store/Breadcrumb.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import ListingView from '../../components/store/ListingView.svelte';
    import type { CategoryLink, ListingFacets, ListingFilterValues, ProductPage } from '../../types';

    interface Props {
        category: CategoryLink;
        breadcrumbs: CategoryLink[];
        subcategories: CategoryLink[];
        filters: ListingFilterValues;
        facets: ListingFacets;
        products: ProductPage;
        price_group: string;
    }

    let { category, breadcrumbs, subcategories, filters, facets, products, price_group }: Props = $props();
</script>

<svelte:head>
    <title>{category.name}{products.current_page > 1 ? ` · Halaman ${products.current_page}` : ''} · Velvet Muse</title>
    <meta name="description" content={`Belanja ${category.name.toLowerCase()}: ${products.total} produk dengan pilihan ukuran dan warna.`} />
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <Breadcrumb parents={breadcrumbs.map((crumb) => ({ href: `/c/${crumb.slug}`, label: crumb.name }))} current={category.name} />

        <h1 class="text-headline-mobile text-on-surface sm:text-headline">{category.name}</h1>

        {#if subcategories.length > 0}
            <ul class="flex flex-wrap gap-2 text-sm" aria-label="Subkategori">
                {#each subcategories as child (child.slug)}
                    <li>
                        <Link href={`/c/${child.slug}`} class="block rounded-full border border-outline-variant px-3 py-1.5 text-on-surface hover:border-primary">{child.name}</Link>
                    </li>
                {/each}
            </ul>
        {/if}

        <ListingView basePath={`/c/${category.slug}`} {filters} {facets} {products} priceGroup={price_group} />
    </main>
</StoreLayout>
