<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { confirmDialog } from '@/lib/dialog';

    interface Props {
        productId: number;
        status: 'draft' | 'active' | 'archived';
        statusLabel: string;
        activation: { can_activate: boolean; can_deactivate: boolean; missing: string[] };
        error?: string;
    }

    let { productId, status, statusLabel, activation, error }: Props = $props();

    let busy = $state(false);

    function send(action: 'activate' | 'deactivate') {
        router.post(`/admin/products/${productId}/${action}`, {}, {
            preserveScroll: true,
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
        });
    }

    async function deactivate() {
        const confirmed = await confirmDialog({
            title: 'Nonaktifkan produk ini?',
            text: 'Produk hilang dari toko, pencarian, dan keranjang pembeli. Pesanan yang sudah dibuat tidak terpengaruh, dan produk bisa diaktifkan lagi kapan saja.',
            confirmText: 'Nonaktifkan',
            danger: true,
        });

        if (confirmed) {
            send('deactivate');
        }
    }
</script>

<aside aria-labelledby="activation-heading" class="grid content-start gap-3 rounded-lg border border-neutral-200 bg-white p-6">
    <h2 id="activation-heading" class="text-base font-semibold text-neutral-900">Status: {statusLabel}</h2>

    {#if status === 'active'}
        <p class="text-sm text-neutral-700">Produk tampil di toko dan bisa dibeli.</p>
    {:else if status === 'archived'}
        <p class="text-sm text-neutral-700">Produk tidak tampil di toko. Data, varian, stok, dan foto tetap tersimpan.</p>
    {/if}

    {#if activation.can_activate}
        {#if activation.missing.length > 0}
            <p class="text-sm text-neutral-700">Lengkapi dulu sebelum produk bisa aktif:</p>
            <ul class="grid list-disc gap-1 pl-5 text-sm text-neutral-700">
                {#each activation.missing as item (item)}
                    <li>{item}</li>
                {/each}
            </ul>
        {:else if status === 'draft'}
            <p class="text-sm text-neutral-700">Semua syarat terpenuhi. Produk siap ditampilkan di toko.</p>
        {/if}
    {/if}

    {#if error}
        <p role="alert" class="text-sm text-red-700">{error}</p>
    {/if}

    {#if activation.can_activate}
        <button
            type="button"
            onclick={() => send('activate')}
            disabled={busy || activation.missing.length > 0}
            class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
        >
            {status === 'archived' ? 'Aktifkan lagi' : 'Aktifkan produk'}
        </button>
    {/if}

    {#if activation.can_deactivate}
        <button
            type="button"
            onclick={deactivate}
            disabled={busy}
            class="rounded-md border border-red-200 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
        >
            Nonaktifkan produk
        </button>
    {/if}
</aside>
