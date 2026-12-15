<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { apiRequest, firstError } from '@/lib/api';

    interface Props {
        slug: string;
        /** null untuk tamu: tombol mengajak login lalu kembali ke produk ini. */
        saved: boolean | null;
    }

    let { slug, saved }: Props = $props();

    // Nilai awal dari server; setelah itu mengikuti tap pembeli.
    // svelte-ignore state_referenced_locally
    let current = $state(saved);
    let busy = $state(false);
    let message = $state<{ text: string; error: boolean; link: boolean } | null>(null);

    async function toggle() {
        if (busy || current === null) {
            return;
        }
        busy = true;
        message = null;
        const next = !current;
        const result = next
            ? await apiRequest('POST', '/api/v1/wishlist', { product: slug })
            : await apiRequest('DELETE', `/api/v1/wishlist/${encodeURIComponent(slug)}`);
        busy = false;
        if (result.ok) {
            current = next;
            message = next ? { text: 'Disimpan ke wishlist.', error: false, link: true } : { text: 'Dihapus dari wishlist.', error: false, link: false };
            return;
        }
        const text = result.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.' : firstError(result.data);
        message = { text, error: true, link: false };
    }

    const buttonClass = 'inline-flex items-center gap-2 rounded-md border border-neutral-300 px-4 py-2.5 text-sm font-medium text-neutral-900 hover:bg-neutral-100 disabled:opacity-50';
</script>

{#snippet heart(filled: boolean)}
    <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 {filled ? 'fill-red-600 stroke-red-600' : 'fill-none stroke-current'}" stroke-width="1.8">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
    </svg>
{/snippet}

<div class="grid gap-2">
    {#if current === null}
        <Link href={`/p/${slug}/save`} class={buttonClass}>{@render heart(false)} Masuk untuk simpan ke wishlist</Link>
    {:else}
        <button type="button" onclick={toggle} disabled={busy} aria-pressed={current} class="{buttonClass} justify-self-start">
            {@render heart(current)} Wishlist
        </button>
    {/if}
    <div aria-live="polite">
        {#if message}
            <p role={message.error ? 'alert' : undefined} class="animate-enter text-sm {message.error ? 'text-red-800' : 'text-neutral-700'}">
                {message.text}
                {#if message.link}<Link href="/account/wishlist" class="font-medium underline underline-offset-2">Lihat wishlist</Link>{/if}
            </p>
        {/if}
    </div>
</div>
