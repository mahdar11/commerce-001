<script lang="ts">
    // Pengganti Link Inertia di test komponen: anchor biasa tanpa router.
    import type { Snippet } from 'svelte';

    let { href, children, ...rest }: { href: string; children?: Snippet; [key: string]: unknown } = $props();
</script>

<a {href} {...rest}>{@render children?.()}</a>
