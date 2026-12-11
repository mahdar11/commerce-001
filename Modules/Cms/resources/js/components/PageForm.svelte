<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import { placeholderCount, type PageFormData } from '../types';

    interface Props {
        form: Writable<InertiaForm<PageFormData>>;
        submitLabel: string;
        onsubmit: () => void;
        slugLocked?: boolean;
    }

    let { form, submitLabel, onsubmit, slugLocked = false }: Props = $props();

    let placeholders = $derived(placeholderCount($form.body));

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<form class="grid max-w-3xl gap-4" onsubmit={submit} novalidate>
    <FormField id="title" name="title" label="Judul" required value={$form.title} error={$form.errors.title}
        oninput={(event) => ($form.title = valueOf(event))} />
    <FormField id="slug" name="slug" label="Slug" value={$form.slug} error={$form.errors.slug} readonly={slugLocked}
        hint={slugLocked ? 'Halaman wajib: alamatnya tetap.' : 'Alamat halaman: /info/slug. Kosongkan untuk dibuat dari judul.'}
        oninput={(event) => ($form.slug = valueOf(event))} />

    <div class="grid gap-1">
        <label for="body" class="text-sm font-medium text-neutral-900">Isi (Markdown)</label>
        <textarea id="body" rows="22" bind:value={$form.body}
            aria-invalid={$form.errors.body ? 'true' : undefined}
            aria-describedby={$form.errors.body ? 'body-error body-hint' : 'body-hint'}
            class="rounded-md border border-neutral-300 px-3 py-2 font-mono text-sm leading-relaxed"></textarea>
        {#if $form.errors.body}<p id="body-error" class="text-sm text-red-700">{$form.errors.body}</p>{/if}
        <p id="body-hint" class="text-xs text-neutral-600">
            <code>## Judul bagian</code>, <code>- butir</code>, <code>**tebal**</code>, <code>[teks](https://…)</code>. HTML tidak diproses.
        </p>
        {#if placeholders > 0}
            <p class="rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">
                Masih ada {placeholders} bagian bertanda <code>[ISI: …]</code>. Halaman baru bisa ditayangkan setelah semuanya dilengkapi.
            </p>
        {/if}
    </div>

    <FormField id="meta_title" name="meta_title" label="Judul untuk mesin pencari (opsional)" value={$form.meta_title} error={$form.errors.meta_title}
        hint="Maksimal 70 karakter. Kosong = judul halaman." oninput={(event) => ($form.meta_title = valueOf(event))} />
    <FormField id="meta_description" name="meta_description" label="Deskripsi untuk mesin pencari (opsional)" value={$form.meta_description}
        error={$form.errors.meta_description} hint="Maksimal 160 karakter." oninput={(event) => ($form.meta_description = valueOf(event))} />

    <label class="flex items-center gap-2 text-sm text-neutral-900">
        <input type="checkbox" bind:checked={$form.is_published} />
        Tayangkan di toko
    </label>

    <div>
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {submitLabel}
        </button>
    </div>
</form>
