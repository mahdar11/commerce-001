<script lang="ts">
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import type { HTMLSelectAttributes } from 'svelte/elements';

    // Select bawaan browser (aman untuk keyboard dan HP) dengan panah Lucide.
    let { children, class: className = '', ...rest }: HTMLSelectAttributes = $props();
</script>

<span class="relative block {className}">
    <select {...rest}
        class="h-11 w-full cursor-pointer appearance-none truncate rounded-control border border-outline-variant bg-surface-lowest pr-10 pl-4 text-sm text-on-surface hover:border-outline focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-60">
        {@render children?.()}
    </select>
    <ChevronDown class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-on-surface-variant" strokeWidth={1.75} aria-hidden="true" />
</span>
