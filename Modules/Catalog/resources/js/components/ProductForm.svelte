<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import SelectField from '@/components/SelectField.svelte';
    import ProductTagPicker from './ProductTagPicker.svelte';
    import type { ProductFormData, ProductFormOptions } from '../types';

    interface Props {
        form: Writable<InertiaForm<ProductFormData>>;
        options: ProductFormOptions;
        submitLabel: string;
        slugLocked?: boolean;
        codeLocked?: boolean;
        onsubmit: () => void;
    }

    let { form, options, submitLabel, slugLocked = false, codeLocked = false, onsubmit }: Props = $props();

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }
</script>

<form class="grid max-w-2xl gap-4 rounded-lg border border-neutral-200 bg-white p-6" onsubmit={submit} novalidate>
    <FormField
        id="name"
        name="name"
        label="Nama produk"
        required
        value={$form.name}
        error={$form.errors.name}
        oninput={(event) => ($form.name = valueOf(event))}
    />
    <FormField
        id="code"
        name="code"
        label="Kode produk"
        required
        readonly={codeLocked}
        hint={codeLocked
            ? 'Terkunci karena sudah dipakai sebagai awalan SKU varian.'
            : 'Awalan SKU, huruf kapital dan angka, mis. MKN-0012.'}
        value={$form.code}
        error={$form.errors.code}
        oninput={(event) => ($form.code = valueOf(event))}
    />
    <FormField
        id="slug"
        name="slug"
        label="Slug URL"
        readonly={slugLocked}
        hint={slugLocked
            ? 'Terkunci karena produk sudah pernah tayang.'
            : 'Kosongkan untuk dibuat otomatis dari nama.'}
        value={$form.slug}
        error={$form.errors.slug}
        oninput={(event) => ($form.slug = valueOf(event))}
    />
    <SelectField
        id="category_id"
        name="category_id"
        label="Kategori"
        placeholder="Belum dipilih"
        options={options.categories.map((c) => ({ value: c.id, label: c.label }))}
        value={$form.category_id}
        error={$form.errors.category_id}
        onchange={(value) => ($form.category_id = value === '' ? null : Number(value))}
    />
    <SelectField
        id="brand_id"
        name="brand_id"
        label="Brand"
        placeholder="Tanpa brand"
        hint="Opsional. Kelola daftar brand di menu Brand."
        options={options.brands.map((b) => ({ value: b.id, label: b.name }))}
        value={$form.brand_id ?? null}
        error={$form.errors.brand_id}
        onchange={(value) => ($form.brand_id = value === '' ? null : Number(value))}
    />
    <ProductTagPicker
        tags={options.tags}
        selected={$form.tag_ids ?? []}
        error={$form.errors.tag_ids}
        onchange={(selected) => ($form.tag_ids = selected)}
    />
    <SelectField
        id="size_chart_id"
        name="size_chart_id"
        label="Size chart"
        placeholder="Tanpa size chart"
        hint="Wajib sebelum aktif, kecuali kategori tanpa ukuran seperti Tas."
        options={options.size_charts.map((s) => ({ value: s.id, label: s.name }))}
        value={$form.size_chart_id}
        error={$form.errors.size_chart_id}
        onchange={(value) => ($form.size_chart_id = value === '' ? null : Number(value))}
    />
    <div>
        <button
            type="submit"
            disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60"
        >
            {submitLabel}
        </button>
    </div>
</form>
