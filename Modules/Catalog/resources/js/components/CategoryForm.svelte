<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import SelectField from '@/components/SelectField.svelte';
    import { categoryGenderLabels, type CategoryFormData, type CategoryGender } from '../types';

    interface Props {
        form: Writable<InertiaForm<CategoryFormData>>;
        parents: { id: number; label: string }[];
        genders: CategoryGender[];
        submitLabel: string;
        onsubmit: () => void;
    }

    let { form, parents, genders, submitLabel, onsubmit }: Props = $props();

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }
</script>

<form class="grid max-w-2xl gap-4 rounded-lg border border-neutral-200 bg-white p-6" onsubmit={submit} novalidate>
    <FormField id="name" name="name" label="Nama kategori" required value={$form.name} error={$form.errors.name}
        oninput={(event) => ($form.name = valueOf(event))} />
    <FormField id="slug" name="slug" label="Slug URL" hint="Kosongkan untuk dibuat otomatis dari nama."
        value={$form.slug} error={$form.errors.slug} oninput={(event) => ($form.slug = valueOf(event))} />
    <SelectField id="parent_id" name="parent_id" label="Induk" placeholder="Tanpa induk (kategori utama)"
        options={parents.map((p) => ({ value: p.id, label: p.label }))} value={$form.parent_id} error={$form.errors.parent_id}
        onchange={(value) => ($form.parent_id = value === '' ? null : Number(value))} />
    <SelectField id="gender" name="gender" label="Gender"
        options={genders.map((g) => ({ value: g, label: categoryGenderLabels[g] }))} value={$form.gender} error={$form.errors.gender}
        onchange={(value) => ($form.gender = value as CategoryGender)} />

    <div class="grid gap-1.5">
        <label for="sort_order" class="text-sm font-medium text-neutral-800">Urutan</label>
        <input id="sort_order" type="number" min="0" max="9999" step="1" inputmode="numeric" bind:value={$form.sort_order}
            aria-describedby={$form.errors.sort_order ? 'sort_order-hint sort_order-error' : 'sort_order-hint'}
            aria-invalid={$form.errors.sort_order ? 'true' : undefined}
            class="w-32 rounded-md border border-neutral-300 px-3 py-2 text-sm aria-invalid:border-red-600" />
        <p id="sort_order-hint" class="text-xs text-neutral-500">Angka kecil tampil lebih dulu.</p>
        {#if $form.errors.sort_order}<p id="sort_order-error" role="alert" class="text-sm text-red-700">{$form.errors.sort_order}</p>{/if}
    </div>

    <fieldset class="grid gap-2">
        <legend class="text-sm font-medium text-neutral-800">Pengaturan</legend>
        <label class="flex items-start gap-2 text-sm text-neutral-800">
            <input type="checkbox" class="mt-0.5" bind:checked={$form.is_active} />
            <span>Aktif <span class="block text-xs text-neutral-500">Kategori nonaktif disembunyikan dari toko; produknya tetap tersimpan.</span></span>
        </label>
        <label class="flex items-start gap-2 text-sm text-neutral-800">
            <input type="checkbox" class="mt-0.5" bind:checked={$form.requires_size_chart} />
            <span>Produk wajib punya size chart <span class="block text-xs text-neutral-500">Matikan untuk kategori tanpa ukuran badan seperti Tas. Berlaku juga untuk subkategorinya.</span></span>
        </label>
    </fieldset>

    <div>
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {submitLabel}
        </button>
    </div>
</form>
