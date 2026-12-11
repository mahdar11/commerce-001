<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { StoreBanner } from '../../types';

    let { banners }: { banners: StoreBanner[] } = $props();
</script>

{#snippet picture(banner: StoreBanner, first: boolean)}
    <img src={banner.image_url} alt={banner.title} width="1600" height="640" decoding="async"
        loading={first ? 'eager' : 'lazy'} fetchpriority={first ? 'high' : 'auto'}
        class="aspect-[5/2] w-full rounded-2xl bg-neutral-100 object-cover" />
{/snippet}

<!-- Digeser oleh pembeli, tidak berjalan sendiri; tepi banner berikutnya terlihat sebagai petunjuk. -->
<section aria-label="Promo">
    <ul class="flex snap-x snap-mandatory gap-3 overflow-x-auto">
        {#each banners as banner, index (banner.image_url)}
            <li class="shrink-0 snap-start {banners.length > 1 ? 'basis-[94%]' : 'basis-full'}">
                {#if banner.link_url}
                    <Link href={banner.link_url} class="block rounded-2xl focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-neutral-900">
                        {@render picture(banner, index === 0)}
                    </Link>
                {:else}
                    {@render picture(banner, index === 0)}
                {/if}
            </li>
        {/each}
    </ul>
</section>
