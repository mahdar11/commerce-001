<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import { tileLayout } from '../../lib/categoryTiles';
    import type { CategoryTile } from '../../types';

    let { categories }: { categories: CategoryTile[] } = $props();

    let layout = $derived(tileLayout(categories.length));

    // Kelas ditulis lengkap agar terpindai Tailwind.
    const equal = { 2: 'lg:grid-cols-2', 3: 'lg:grid-cols-3', 4: 'lg:grid-cols-4', 5: 'lg:grid-cols-5' };
    let grid = $derived(
        layout.large
            ? `lg:grid-rows-[repeat(2,13.5rem)] ${layout.columns === 3 ? 'lg:grid-cols-[1.25fr_1fr_1fr]' : 'lg:grid-cols-[1.25fr_1fr_1fr_1fr]'}`
            : equal[layout.columns],
    );
</script>

<!-- Layar kecil: digeser menyamping sampai tepi layar. Layar lebar: kolom penuh. -->
<ul class="-mx-4 -my-4 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 py-4 [scrollbar-width:none] sm:-mx-6 sm:scroll-px-6 sm:gap-4 sm:px-6 lg:m-0 lg:grid lg:gap-5 lg:overflow-visible lg:p-0 [&::-webkit-scrollbar]:hidden {grid}">
    {#each categories as category, index (category.slug)}
        {@const large = layout.large && index === 0}
        <li class="w-58 shrink-0 snap-start sm:w-72 lg:w-auto {large ? 'lg:row-span-2' : ''}">
            <Link href={`/c/${category.slug}`}
                class="group relative flex aspect-[3/2] items-end overflow-hidden rounded-card bg-primary-container text-white shadow-rest transition-shadow duration-350 ease-card hover:shadow-lift focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {layout.large ? 'lg:aspect-auto lg:h-full' : ''}">
                {#if category.image_url}
                    <!-- Foto tegak dipotong mendatar: sepertiga atas dipertahankan supaya wajah tidak terpotong. -->
                    <img src={category.image_url} alt="" loading="lazy" decoding="async"
                        class="absolute inset-0 h-full w-full object-cover object-[50%_18%] transition-transform duration-350 ease-card group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100" />
                {:else}
                    <span aria-hidden="true" class="absolute inset-0 grid place-items-center text-6xl font-semibold text-white/15">{category.name.charAt(0)}</span>
                {/if}
                <!-- Gradasi navy di bawah nama: teks putih tetap terbaca di atas foto terang. -->
                <span class="relative flex w-full items-center justify-between gap-3 bg-linear-to-t from-primary/90 via-primary/60 to-transparent px-4 pt-12 pb-3.5 font-semibold {large ? 'text-lg lg:px-6 lg:pt-24 lg:pb-5 lg:text-2xl' : 'text-lg'}">
                    {category.name}
                    <ArrowRight class="size-5 shrink-0 transition-transform duration-150 ease-state group-hover:translate-x-1 motion-reduce:transition-none motion-reduce:group-hover:translate-x-0" strokeWidth={1.75} aria-hidden="true" />
                </span>
            </Link>
        </li>
    {/each}
</ul>
