<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import type { TagFormData } from '../types';

    interface Props {
        form: Writable<InertiaForm<TagFormData>>;
        submitLabel: string;
        onsubmit: () => void;
    }

    let { form, submitLabel, onsubmit }: Props = $props();

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<form class="grid max-w-xl gap-4" onsubmit={submit} novalidate>
    <FormField id="name" name="name" label="Nama tag" required value={$form.name} error={$form.errors.name}
        hint="Mis. Lebaran, Best Seller, Koleksi Baru."
        oninput={(event) => ($form.name = valueOf(event))} />
    <FormField id="slug" name="slug" label="Slug" value={$form.slug} error={$form.errors.slug}
        hint="Alamat halaman tag: /t/slug. Kosongkan untuk dibuat dari nama."
        oninput={(event) => ($form.slug = valueOf(event))} />

    <div class="grid gap-1">
        <label class="flex items-center gap-2 text-sm font-medium text-neutral-900">
            <input type="checkbox" name="show_badge" bind:checked={$form.show_badge} aria-describedby="show-badge-hint" />
            Tampilkan sebagai label di kartu produk
        </label>
        <p id="show-badge-hint" class="text-xs text-neutral-500">Maksimal 2 label per kartu, urut nama tag.</p>
    </div>

    <FormField id="home_position" name="home_position" label="Urutan rak di beranda (opsional)" inputmode="numeric"
        value={String($form.home_position ?? '')} error={$form.errors.home_position}
        hint="Isi 1–99 untuk menampilkan rak produk tag ini di beranda; angka kecil tampil lebih dulu. Maksimal 4 rak. Kosongkan bila tidak perlu."
        oninput={(event) => ($form.home_position = valueOf(event))} />

    <div>
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {submitLabel}
        </button>
    </div>
</form>
