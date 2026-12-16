<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import { confirmDialog } from '@/lib/dialog';
    import { formatRupiah } from '@/lib/money';
    import type { AdminVariantRow } from '../types';

    interface Props {
        variant: AdminVariantRow;
        canEditPrice: boolean;
        /** Hanya selama produk masih draf; server tetap memeriksa aturannya. */
        canDelete?: boolean;
    }

    let { variant, canEditPrice, canDelete = false }: Props = $props();
    let deleting = $state(false);

    // svelte-ignore state_referenced_locally
    const form = useForm({
        price: String(variant.price),
        compare_at_price: variant.compare_at_price === null ? '' : String(variant.compare_at_price),
        weight_g: String(variant.weight_g),
        status: variant.status,
    });

    let errors = $derived($form.errors as Record<string, string | undefined>);
    let firstError = $derived(Object.values(errors).find(Boolean));

    function save() {
        $form
            .transform((data) => ({ ...data, compare_at_price: data.compare_at_price === '' ? null : data.compare_at_price }))
            .patch(`/admin/variants/${variant.id}`, {
                preserveScroll: true,
                // Nilai tersimpan menjadi acuan baru, jadi tombol Simpan nonaktif lagi sampai ada perubahan.
                onSuccess: () => $form.defaults(),
            });
    }

    async function remove() {
        const confirmed = await confirmDialog({
            title: `Hapus varian ${variant.sku}?`,
            text: 'Varian dihapus dari produk ini. Bila kombinasi yang sama dibuat lagi, varian ini kembali.',
            confirmText: 'Hapus varian',
            danger: true,
        });

        if (!confirmed) {
            return;
        }

        router.delete(`/admin/variants/${variant.id}`, {
            preserveScroll: true,
            onStart: () => (deleting = true),
            onFinish: () => (deleting = false),
        });
    }

    const input = 'w-28 rounded-md border border-neutral-300 px-2 py-1.5 text-sm tabular-nums read-only:bg-neutral-100 read-only:text-neutral-500 aria-invalid:border-red-600';
</script>

<tr class="align-top">
    <td class="px-4 py-3">
        <div class="font-mono text-neutral-900">{variant.sku}</div>
        <div class="text-neutral-600">{variant.label || '—'}</div>
    </td>
    <td class="px-4 py-3">
        <label class="sr-only" for="price-{variant.id}">Harga {variant.sku}</label>
        <input id="price-{variant.id}" type="number" min="0" step="1" class={input} readonly={!canEditPrice}
            bind:value={$form.price} aria-invalid={errors.price ? 'true' : undefined} />
        <div class="mt-1 text-xs text-neutral-500">{formatRupiah(Number($form.price) || 0)}</div>
    </td>
    <td class="px-4 py-3">
        <label class="sr-only" for="compare-{variant.id}">Harga coret {variant.sku}</label>
        <input id="compare-{variant.id}" type="number" min="0" step="1" class={input} readonly={!canEditPrice}
            placeholder="—" bind:value={$form.compare_at_price} aria-invalid={errors.compare_at_price ? 'true' : undefined} />
    </td>
    <td class="px-4 py-3">
        <label class="sr-only" for="weight-{variant.id}">Berat gram {variant.sku}</label>
        <input id="weight-{variant.id}" type="number" min="1" step="1" class={input}
            bind:value={$form.weight_g} aria-invalid={errors.weight_g ? 'true' : undefined} />
    </td>
    <td class="px-4 py-3">
        <label class="sr-only" for="status-{variant.id}">Status {variant.sku}</label>
        <select id="status-{variant.id}" bind:value={$form.status} aria-invalid={errors.status ? 'true' : undefined}
            class="rounded-md border border-neutral-300 px-2 py-1.5 text-sm aria-invalid:border-red-600">
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
    </td>
    <td class="px-4 py-3 text-right">
        <div class="flex justify-end gap-2">
            <button type="button" onclick={save} disabled={$form.processing || !$form.isDirty || deleting}
                class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 disabled:opacity-50">
                Simpan <span class="sr-only">{variant.sku}</span>
            </button>
            {#if canDelete}
                <button type="button" onclick={remove} disabled={$form.processing || deleting}
                    class="rounded-md border border-red-200 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-50">
                    Hapus <span class="sr-only">{variant.sku}</span>
                </button>
            {/if}
        </div>
        {#if firstError}
            <p role="alert" class="mt-1 max-w-48 text-left text-xs text-red-700">{firstError}</p>
        {/if}
    </td>
</tr>
