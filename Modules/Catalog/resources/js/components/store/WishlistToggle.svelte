<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Heart from '@lucide/svelte/icons/heart';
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

    const buttonClass = 'btn-secondary justify-self-start';
</script>

{#snippet heart(filled: boolean)}
    <Heart class="size-5 {filled ? 'fill-red-600 text-red-600' : ''}" strokeWidth={1.75} aria-hidden="true" />
{/snippet}

<div class="grid gap-2">
    {#if current === null}
        <Link href={`/p/${slug}/save`} class={buttonClass}>{@render heart(false)} Masuk untuk simpan ke wishlist</Link>
    {:else}
        <button type="button" onclick={toggle} disabled={busy} aria-pressed={current} class={buttonClass}>
            {@render heart(current)} Wishlist
        </button>
    {/if}
    <div aria-live="polite">
        {#if message}
            <p role={message.error ? 'alert' : undefined} class="animate-enter text-sm {message.error ? 'text-red-800' : 'text-on-surface-variant'}">
                {message.text}
                {#if message.link}<Link href="/account/wishlist" class="font-medium underline underline-offset-2">Lihat wishlist</Link>{/if}
            </p>
        {/if}
    </div>
</div>
