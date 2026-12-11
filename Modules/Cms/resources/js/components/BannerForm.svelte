<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import type { BannerFormData } from '../types';

    interface Props {
        form: Writable<InertiaForm<BannerFormData>>;
        submitLabel: string;
        onsubmit: () => void;
        /** Gambar yang sudah tersimpan (halaman ubah). */
        currentImage?: string | null;
    }

    let { form, submitLabel, onsubmit, currentImage = null }: Props = $props();

    const schedule = [
        { field: 'starts_at', label: 'Mulai tayang (WIB)', hint: 'Kosongkan untuk langsung tayang.' },
        { field: 'ends_at', label: 'Selesai tayang (WIB)', hint: 'Kosongkan untuk tayang terus.' },
    ] as const;

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }

    function pick(event: Event) {
        $form.image = (event.currentTarget as HTMLInputElement).files?.[0] ?? null;
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<form class="grid max-w-xl gap-4" onsubmit={submit} novalidate>
    <FormField id="title" name="title" label="Judul" required value={$form.title} error={$form.errors.title}
        hint="Dibacakan pembaca layar sebagai pengganti gambar; tulis isi banner, mis. “Koleksi Lebaran, diskon 20%”."
        oninput={(event) => ($form.title = valueOf(event))} />

    <div class="grid gap-2">
        <label for="image" class="text-sm font-medium text-neutral-800">Gambar</label>
        {#if currentImage && !$form.image}
            <img src={currentImage} alt="Gambar saat ini" class="aspect-[5/2] w-full rounded-lg border border-neutral-200 object-cover" />
        {/if}
        <input id="image" type="file" accept="image/jpeg,image/png,image/webp" onchange={pick}
            aria-describedby={$form.errors.image ? 'image-hint image-error' : 'image-hint'} aria-invalid={$form.errors.image ? 'true' : undefined}
            class="text-sm file:mr-2 file:rounded-md file:border file:border-neutral-300 file:bg-white file:px-2 file:py-1" />
        <p id="image-hint" class="text-sm text-neutral-500">
            Ukuran ideal 1600 × 640 piksel (5:2). Rasio lain akan terpotong di tepinya. JPEG, PNG, atau WebP.
        </p>
        {#if $form.errors.image}
            <p id="image-error" role="alert" class="text-sm text-red-700">{$form.errors.image}</p>
        {/if}
    </div>

    <FormField id="link_url" name="link_url" label="Tautan (opsional)" value={$form.link_url} error={$form.errors.link_url}
        hint="Halaman toko ini yang dibuka saat banner diklik, mis. /t/lebaran atau /c/gamis."
        oninput={(event) => ($form.link_url = valueOf(event))} />

    <div class="grid gap-4 sm:grid-cols-2">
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

    <FormField id="sort_order" name="sort_order" label="Urutan" inputmode="numeric" value={$form.sort_order} error={$form.errors.sort_order}
        hint="Angka kecil tampil lebih dulu. Beranda menampilkan paling banyak 5 banner."
        oninput={(event) => ($form.sort_order = valueOf(event))} />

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
