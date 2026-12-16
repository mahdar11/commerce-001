<script lang="ts">
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { formatDate } from '@/lib/datetime';
    import type { PublicPage } from '../types';

    let { page }: { page: PublicPage } = $props();
</script>

<svelte:head>
    <title>{page.meta_title ?? page.title} · Velvet Muse</title>
    {#if page.meta_description}<meta name="description" content={page.meta_description} />{/if}
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid max-w-3xl gap-4">
        <h1 class="text-headline-mobile text-on-surface sm:text-headline">{page.title}</h1>
        <!-- body_html dari MarkdownRenderer: HTML mentah dibuang dan tautan tidak aman diblokir di server (T7). -->
        <!-- eslint-disable-next-line svelte/no-at-html-tags -->
        <article class="cms-content">{@html page.body_html}</article>
        <p class="text-xs text-on-surface-variant">Diperbarui {formatDate(page.updated_at)}</p>
    </main>
</StoreLayout>
