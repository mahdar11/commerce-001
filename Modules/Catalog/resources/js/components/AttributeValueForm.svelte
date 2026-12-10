<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import type { AdminAttribute } from '../types';

    interface Props {
        attribute: AdminAttribute;
    }

    let { attribute }: Props = $props();

    let swatch = $derived(attribute.type === 'swatch');

    const form = useForm({ value: '', label: '', hex_color: '#000000', sort_order: '0' });

    let errors = $derived($form.errors as Record<string, string | undefined>);

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form
            .transform((data) => ({ ...data, hex_color: swatch ? data.hex_color.toUpperCase() : null }))
            .post(`/admin/attributes/${attribute.id}/values`, { preserveScroll: true, onSuccess: () => $form.reset() });
    }

    const input = 'rounded-md border border-neutral-300 px-3 py-2 text-sm aria-invalid:border-red-600';
</script>

<form class="flex flex-wrap items-start gap-3" onsubmit={submit} novalidate>
    <div class="grid gap-1">
        <label for="new-{attribute.code}-value" class="text-xs font-medium text-neutral-700">Kode SKU</label>
        <input id="new-{attribute.code}-value" type="text" maxlength="16" bind:value={$form.value} placeholder={swatch ? 'HTM' : 'XL'}
            aria-invalid={errors.value ? 'true' : undefined} aria-describedby="new-{attribute.code}-value-hint"
            class="{input} w-28 font-mono uppercase" />
        <p id="new-{attribute.code}-value-hint" class="max-w-40 text-xs text-neutral-500">Masuk ke SKU; tidak bisa diubah nanti.</p>
        {#if errors.value}<p role="alert" class="max-w-56 text-xs text-red-700">{errors.value}</p>{/if}
    </div>
    <div class="grid gap-1">
        <label for="new-{attribute.code}-label" class="text-xs font-medium text-neutral-700">Label</label>
        <input id="new-{attribute.code}-label" type="text" maxlength="64" bind:value={$form.label} placeholder={swatch ? 'Hitam' : 'XL'}
            aria-invalid={errors.label ? 'true' : undefined} class="{input} w-40" />
        {#if errors.label}<p role="alert" class="text-xs text-red-700">{errors.label}</p>{/if}
    </div>
    {#if swatch}
        <div class="grid gap-1">
            <label for="new-{attribute.code}-hex" class="text-xs font-medium text-neutral-700">Warna</label>
            <input id="new-{attribute.code}-hex" type="color" bind:value={$form.hex_color}
                aria-invalid={errors.hex_color ? 'true' : undefined} class="h-9 w-14 rounded border border-neutral-300" />
            {#if errors.hex_color}<p role="alert" class="text-xs text-red-700">{errors.hex_color}</p>{/if}
        </div>
    {/if}
    <div class="grid gap-1">
        <label for="new-{attribute.code}-order" class="text-xs font-medium text-neutral-700">Urutan</label>
        <input id="new-{attribute.code}-order" type="number" min="0" max="9999" step="1" bind:value={$form.sort_order}
            aria-invalid={errors.sort_order ? 'true' : undefined} class="{input} w-20 tabular-nums" />
        {#if errors.sort_order}<p role="alert" class="text-xs text-red-700">{errors.sort_order}</p>{/if}
    </div>
    <button type="submit" disabled={$form.processing}
        class="mt-5 rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-50">
        Tambah <span class="sr-only">{attribute.name}</span>
    </button>
</form>
