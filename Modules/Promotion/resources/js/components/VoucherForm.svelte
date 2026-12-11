<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import SelectField from '@/components/SelectField.svelte';
    import type { CategoryOption, VoucherFormData, VoucherType } from '../types';

    interface Props {
        form: Writable<InertiaForm<VoucherFormData>>;
        categories: CategoryOption[];
        submitLabel: string;
        onsubmit: () => void;
        /** Jumlah pemakaian (halaman ubah). */
        usedCount?: number;
    }

    let { form, categories, submitLabel, onsubmit, usedCount = 0 }: Props = $props();

    const types = [
        { value: 'fixed', label: 'Nominal (Rp)' },
        { value: 'percent', label: 'Persen (%)' },
    ];
    const schedule = [
        { field: 'starts_at', label: 'Mulai berlaku (WIB)', hint: 'Kosongkan untuk langsung berlaku.' },
        { field: 'ends_at', label: 'Selesai berlaku (WIB)', hint: 'Kosongkan untuk berlaku terus.' },
    ] as const;

    let percent = $derived($form.type === 'percent');

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<form class="grid max-w-xl gap-4" onsubmit={submit} novalidate>
    <FormField id="code" name="code" label="Kode voucher" autocomplete="off" required value={$form.code} error={$form.errors.code}
        hint="Diketik pembeli saat checkout, mis. LEBARAN27. Huruf, angka, - atau _, tanpa spasi."
        oninput={(event) => ($form.code = valueOf(event).toUpperCase())} />

    <div class="grid gap-4 sm:grid-cols-2">
        <SelectField id="type" name="type" label="Jenis potongan" options={types} value={$form.type} error={$form.errors.type}
            onchange={(value) => ($form.type = value as VoucherType)} />
        <FormField id="value" name="value" label={percent ? 'Besar potongan (%)' : 'Besar potongan (Rp)'} inputmode="numeric" required
            value={$form.value} error={$form.errors.value} oninput={(event) => ($form.value = valueOf(event))} />
        {#if percent}
            <FormField id="max_discount" name="max_discount" label="Potongan paling banyak (Rp)" inputmode="numeric"
                hint="Kosongkan bila tanpa batas." value={$form.max_discount} error={$form.errors.max_discount}
                oninput={(event) => ($form.max_discount = valueOf(event))} />
        {/if}
        <FormField id="min_subtotal" name="min_subtotal" label="Minimal belanja (Rp)" inputmode="numeric"
            hint="Harga barang, belum termasuk ongkir." value={$form.min_subtotal} error={$form.errors.min_subtotal}
            oninput={(event) => ($form.min_subtotal = valueOf(event))} />
        <FormField id="quota" name="quota" label="Kuota seluruhnya" inputmode="numeric"
            hint={usedCount > 0 ? `Sudah dipakai ${usedCount} kali. Kosongkan bila tanpa batas.` : 'Kosongkan bila tanpa batas.'}
            value={$form.quota} error={$form.errors.quota} oninput={(event) => ($form.quota = valueOf(event))} />
        <FormField id="per_customer_limit" name="per_customer_limit" label="Batas per pembeli" inputmode="numeric"
            hint="Kosongkan bila tanpa batas." value={$form.per_customer_limit} error={$form.errors.per_customer_limit}
            oninput={(event) => ($form.per_customer_limit = valueOf(event))} />
        {#each schedule as { field, label, hint } (field)}
            <div class="grid content-start gap-1.5">
                <label for={field} class="text-sm font-medium text-neutral-800">{label}</label>
                <input id={field} name={field} type="datetime-local" value={$form[field]} oninput={(event) => ($form[field] = valueOf(event))}
                    aria-invalid={$form.errors[field] ? 'true' : undefined}
                    aria-describedby={$form.errors[field] ? `${field}-hint ${field}-error` : `${field}-hint`}
                    class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 aria-[invalid=true]:border-red-600" />
                <p id={`${field}-hint`} class="text-sm text-neutral-500">{hint}</p>
                {#if $form.errors[field]}
                    <p id={`${field}-error`} role="alert" class="text-sm text-red-700">{$form.errors[field]}</p>
                {/if}
            </div>
        {/each}
    </div>

    <fieldset class="grid gap-2" aria-describedby={$form.errors.category_ids ? 'category-hint category-error' : 'category-hint'}>
        <legend class="text-sm font-medium text-neutral-800">Hanya untuk kategori</legend>
        <p id="category-hint" class="text-sm text-neutral-500">
            Tanpa pilihan, voucher berlaku untuk semua barang. Bila dipilih, potongan dan minimal belanja hanya menghitung barang dari kategori itu
            dan subkategorinya.
        </p>
        {#if categories.length > 0}
            <div class="grid max-h-56 gap-1.5 overflow-y-auto rounded-md border border-neutral-300 bg-white p-3">
                {#each categories as category (category.id)}
                    <label class="flex items-center gap-2 text-sm text-neutral-800">
                        <input type="checkbox" value={category.id} bind:group={$form.category_ids} />
                        {category.label}
                    </label>
                {/each}
            </div>
        {/if}
        {#if $form.errors.category_ids}
            <p id="category-error" role="alert" class="text-sm text-red-700">{$form.errors.category_ids}</p>
        {/if}
    </fieldset>

    <label class="flex items-center gap-2 text-sm text-neutral-800">
        <input type="checkbox" name="for_resellers" bind:checked={$form.for_resellers} />
        Berlaku juga untuk reseller (di atas harga reseller)
    </label>
    <label class="flex items-center gap-2 text-sm text-neutral-800">
        <input type="checkbox" name="is_active" bind:checked={$form.is_active} />
        Aktif
    </label>

    <div>
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {submitLabel}
        </button>
    </div>
</form>
