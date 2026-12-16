<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';

    interface Props {
        /** Halaman di antara Beranda dan halaman ini. */
        parents?: { href: string; label: string }[];
        current: string;
    }

    let { parents = [], current }: Props = $props();
</script>

<nav aria-label="Breadcrumb" class="text-sm text-on-surface-variant">
    <ol class="flex flex-wrap items-center gap-1.5">
        {#each [{ href: '/', label: 'Beranda' }, ...parents] as crumb (crumb.href)}
            <li class="flex items-center gap-1.5">
                <Link href={crumb.href} class="hover:text-primary hover:underline">{crumb.label}</Link>
                <ChevronRight class="size-3.5 text-outline" strokeWidth={1.75} aria-hidden="true" />
            </li>
        {/each}
        <li aria-current="page" class="text-on-surface">{current}</li>
    </ol>
</nav>
