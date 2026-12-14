<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import { confirmDialog } from '@/lib/dialog';
    import type { AdminAttributeValue } from '../types';

    interface Props {
        value: AdminAttributeValue;
        swatch: boolean;
    }

    let { value, swatch }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm({
        label: value.label,
        hex_color: value.hex_color ?? '#000000',
        sort_order: String(value.sort_order),
    });

    let errors = $derived($form.errors as Record<string, string | undefined>);
    let firstError = $derived(Object.values(errors).find(Boolean));

    function save(event: SubmitEvent) {
        event.preventDefault();
        $form
            .transform((data) => ({ ...data, hex_color: swatch ? data.hex_color.toUpperCase() : null }))
            .patch(`/admin/attribute-values/${value.id}`, { preserveScroll: true, onSuccess: () => $form.defaults() });
    }

    async function remove() {
        if (await confirmDialog({ title: `Hapus ${value.label}?`, confirmText: 'Hapus nilai', danger: true })) {
            router.delete(`/admin/attribute-values/${value.id}`, { preserveScroll: true });
        }
    }

    const input = 'rounded-md border border-neutral-300 px-2 py-1.5 text-sm aria-invalid:border-red-600';
</script>

<tr class="align-top">
    <td class="px-4 py-3 font-mono text-neutral-900">{value.value}</td>
    <td class="px-4 py-3">
        <form id="value-{value.id}" onsubmit={save} novalidate></form>
        <label class="sr-only" for="label-{value.id}">Label {value.value}</label>
        <input id="label-{value.id}" form="value-{value.id}" type="text" maxlength="64" bind:value={$form.label}
            aria-invalid={errors.label ? 'true' : undefined} class="{input} w-40" />
    </td>
    {#if swatch}
        <td class="px-4 py-3">
            <label class="sr-only" for="hex-{value.id}">Warna {value.value}</label>
            <input id="hex-{value.id}" form="value-{value.id}" type="color" bind:value={$form.hex_color}
                aria-invalid={errors.hex_color ? 'true' : undefined} class="h-8 w-12 rounded border border-neutral-300" />
        </td>
    {/if}
    <td class="px-4 py-3">
        <label class="sr-only" for="order-{value.id}">Urutan {value.value}</label>
        <input id="order-{value.id}" form="value-{value.id}" type="number" min="0" max="9999" step="1" bind:value={$form.sort_order}
            aria-invalid={errors.sort_order ? 'true' : undefined} class="{input} w-20 tabular-nums" />
    </td>
    <td class="px-4 py-3 text-right tabular-nums text-neutral-700">{value.variants_count}</td>
    <td class="px-4 py-3 text-right whitespace-nowrap">
        <button type="submit" form="value-{value.id}" disabled={$form.processing || !$form.isDirty}
            class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 disabled:opacity-50">
            Simpan <span class="sr-only">{value.label}</span>
        </button>
        <button type="button" onclick={remove} disabled={value.variants_count > 0}
            title={value.variants_count > 0 ? 'Dipakai varian; kodenya bagian dari SKU.' : undefined}
            class="ml-2 rounded-md border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-40">
            Hapus <span class="sr-only">{value.label}</span>
        </button>
        {#if firstError}
            <p role="alert" class="mt-1 text-left text-xs text-red-700">{firstError}</p>
        {/if}
    </td>
</tr>
