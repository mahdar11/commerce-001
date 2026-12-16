<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';

    let { href, label }: { href: string; label: string } = $props();
</script>

<Link {href} class="inline-flex items-center gap-1.5 justify-self-start rounded-md py-1 text-sm font-medium text-on-surface-variant hover:text-primary">
    <ArrowLeft class="size-4" strokeWidth={1.75} aria-hidden="true" />
    {label}
</Link>
