<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { StoreBanner } from '../../types';

    let { banners }: { banners: StoreBanner[] } = $props();

    let list: HTMLUListElement | undefined = $state();
    let active = $state(0);

    // Banner yang paling dekat ke tepi kiri area geser. ul diberi `relative` agar offsetLeft dihitung dari ul.
    function nearest(): number {
        if (!list) return 0;
        const items = Array.from(list.children) as HTMLElement[];
        let best = 0;
        items.forEach((item, index) => {
            if (Math.abs(item.offsetLeft - list!.scrollLeft) < Math.abs(items[best].offsetLeft - list!.scrollLeft)) best = index;
        });

        return best;
    }

    function go(index: number) {
        const item = list?.children[index] as HTMLElement | undefined;
        if (!list || !item) return;
        const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
        list.scrollTo({ left: item.offsetLeft, behavior: reduce ? 'auto' : 'smooth' });
        active = index;
    }
</script>

{#snippet picture(banner: StoreBanner, first: boolean)}
    <img src={banner.image_url} alt={banner.title} width="1600" height="640" decoding="async"
        loading={first ? 'eager' : 'lazy'} fetchpriority={first ? 'high' : 'auto'}
        class="aspect-[5/2] w-full rounded-2xl bg-neutral-100 object-cover" />
{/snippet}

<!-- Digeser oleh pembeli atau lewat titik penanda, tidak berjalan sendiri; tepi banner berikutnya terlihat sebagai petunjuk. -->
<section aria-label="Promo" class="grid gap-3">
    <ul bind:this={list} onscroll={() => (active = nearest())}
        class="relative flex snap-x snap-mandatory gap-3 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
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

    {#if banners.length > 1}
        <div role="group" aria-label="Pilih banner" class="flex justify-center">
            {#each banners as banner, index (banner.image_url)}
                <!-- Area sentuh 24px, titiknya kecil; yang tampil memanjang jadi garis. -->
                <button type="button" onclick={() => go(index)} aria-label={`Banner ${index + 1} dari ${banners.length}`}
                    aria-current={active === index ? 'true' : undefined}
                    class="group grid size-6 place-items-center rounded-full focus-visible:outline-2 focus-visible:outline-neutral-900">
                    <span class="h-1.5 rounded-full transition-[width,background-color] duration-200 ease-(--ease-snappy) motion-reduce:transition-none
                        {active === index ? 'w-5 bg-neutral-900' : 'w-1.5 bg-neutral-300 group-hover:bg-neutral-500'}"></span>
                </button>
            {/each}
        </div>
    {/if}
</section>
