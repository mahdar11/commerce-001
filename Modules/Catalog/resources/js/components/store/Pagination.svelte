<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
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
    const linkClass = 'flex h-10 min-w-10 items-center justify-center gap-1 rounded-full px-3 text-sm';
</script>

{#if last > 1}
    <nav aria-label="Halaman" class="flex flex-wrap items-center justify-center gap-1">
        {#if current > 1}
            <Link href={href(current - 1)} rel="prev" class="{linkClass} text-on-surface-variant hover:bg-surface-container"><ChevronLeft class="size-4" strokeWidth={1.75} aria-hidden="true" /> Sebelumnya</Link>
        {/if}
        {#each pageWindow(current, last) as page, index (index)}
            {#if page === null}
                <span class="{linkClass} text-on-surface-variant" aria-hidden="true">…</span>
            {:else if page === current}
                <span aria-current="page" class="{linkClass} bg-primary font-medium text-on-primary">{page}</span>
            {:else}
                <Link href={href(page)} class="{linkClass} text-on-surface-variant hover:bg-surface-container">
                    <span class="sr-only">Halaman</span> {page}
                </Link>
            {/if}
        {/each}
        {#if current < last}
            <Link href={href(current + 1)} rel="next" class="{linkClass} text-on-surface-variant hover:bg-surface-container">Berikutnya <ChevronRight class="size-4" strokeWidth={1.75} aria-hidden="true" /></Link>
        {/if}
    </nav>
{/if}
