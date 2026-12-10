<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { listingQuery, pageWindow } from '../../lib/listing';
    import type { ListingFilterValues } from '../../types';

    interface Props {
        basePath: string;
        filters: ListingFilterValues;
        current: number;
        last: number;
    }

    let { basePath, filters, current, last }: Props = $props();

    const href = (page: number) => `${basePath}${listingQuery(filters, page)}`;
    const linkClass = 'flex h-10 min-w-10 items-center justify-center rounded-md px-3 text-sm';
</script>

{#if last > 1}
    <nav aria-label="Halaman" class="flex flex-wrap items-center justify-center gap-1">
        {#if current > 1}
            <Link href={href(current - 1)} rel="prev" class="{linkClass} text-neutral-700 hover:bg-neutral-100">‹ Sebelumnya</Link>
        {/if}
        {#each pageWindow(current, last) as page, index (index)}
            {#if page === null}
                <span class="{linkClass} text-neutral-500" aria-hidden="true">…</span>
            {:else if page === current}
                <span aria-current="page" class="{linkClass} bg-neutral-900 font-medium text-white">{page}</span>
            {:else}
                <Link href={href(page)} class="{linkClass} text-neutral-700 hover:bg-neutral-100">
                    <span class="sr-only">Halaman</span> {page}
                </Link>
            {/if}
        {/each}
        {#if current < last}
            <Link href={href(current + 1)} rel="next" class="{linkClass} text-neutral-700 hover:bg-neutral-100">Berikutnya ›</Link>
        {/if}
    </nav>
{/if}
