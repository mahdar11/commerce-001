<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { StorePageLink } from '@/types/store';

    // Persetujuan saat mendaftar (UU PDP). Hanya halaman yang sudah tayang yang ditautkan.
    let pages = $derived((($page.props as { store?: { pages?: StorePageLink[] } | null }).store?.pages ?? []));
    let terms = $derived(pages.find((p) => p.slug === 'syarat-ketentuan') ?? null);
    let privacy = $derived(pages.find((p) => p.slug === 'kebijakan-privasi') ?? null);
</script>

{#if terms || privacy}
    <p class="text-xs text-on-surface-variant">
        Dengan mendaftar, termasuk lewat Google, Anda menyetujui
        {#if terms}<Link href="/info/syarat-ketentuan" class="font-medium text-on-surface underline underline-offset-2">{terms.title}</Link>{/if}
        {#if terms && privacy} dan {/if}
        {#if privacy}<Link href="/info/kebijakan-privasi" class="font-medium text-on-surface underline underline-offset-2">{privacy.title}</Link>{/if}
        kami.
    </p>
{/if}
