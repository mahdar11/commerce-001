<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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
    <title>{category.name}{products.current_page > 1 ? ` · Halaman ${products.current_page}` : ''} · Toko Fashion</title>
    <meta name="description" content={`Belanja ${category.name.toLowerCase()}: ${products.total} produk dengan pilihan ukuran dan warna.`} />
</svelte:head>

<StoreLayout>
    <main class="grid gap-6">
        <nav aria-label="Breadcrumb" class="text-sm text-neutral-600">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><Link href="/" class="hover:text-neutral-900 hover:underline">Beranda</Link></li>
                {#each breadcrumbs as crumb (crumb.slug)}
                    <li aria-hidden="true">/</li>
                    <li><Link href={`/c/${crumb.slug}`} class="hover:text-neutral-900 hover:underline">{crumb.name}</Link></li>
                {/each}
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-neutral-900">{category.name}</li>
            </ol>
        </nav>

        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900">{category.name}</h1>

        {#if subcategories.length > 0}
            <ul class="flex flex-wrap gap-2 text-sm" aria-label="Subkategori">
                {#each subcategories as child (child.slug)}
                    <li>
                        <Link href={`/c/${child.slug}`} class="block rounded-full border border-neutral-300 px-3 py-1.5 text-neutral-800 hover:border-neutral-900">{child.name}</Link>
                    </li>
                {/each}
            </ul>
        {/if}

        <ListingView basePath={`/c/${category.slug}`} {filters} {facets} {products} priceGroup={price_group} />
    </main>
</StoreLayout>
