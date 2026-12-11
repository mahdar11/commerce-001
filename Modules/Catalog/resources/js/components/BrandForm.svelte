<script lang="ts">
    import type { InertiaForm } from '@inertiajs/svelte';
    import type { Writable } from 'svelte/store';
    import FormField from '@/components/FormField.svelte';
    import type { BrandFormData } from '../types';

    interface Props {
        form: Writable<InertiaForm<BrandFormData>>;
        submitLabel: string;
        onsubmit: () => void;
        /** Logo yang sudah tersimpan (halaman ubah). */
        currentLogo?: string | null;
    }

    let { form, submitLabel, onsubmit, currentLogo = null }: Props = $props();

    function submit(event: SubmitEvent) {
        event.preventDefault();
        onsubmit();
    }

    function pick(event: Event) {
        const input = event.currentTarget as HTMLInputElement;
        $form.logo = input.files?.[0] ?? null;
        if ($form.logo) {
            $form.remove_logo = false;
        }
    }

    function valueOf(event: Event): string {
        return (event.currentTarget as HTMLInputElement).value;
    }
</script>

<form class="grid max-w-xl gap-4" onsubmit={submit} novalidate>
    <FormField id="name" name="name" label="Nama brand" required value={$form.name} error={$form.errors.name}
        oninput={(event) => ($form.name = valueOf(event))} />
    <FormField id="slug" name="slug" label="Slug" value={$form.slug} error={$form.errors.slug}
        hint="Alamat halaman brand: /b/slug. Kosongkan untuk dibuat dari nama."
        oninput={(event) => ($form.slug = valueOf(event))} />

    <div class="grid gap-2">
        <label for="logo" class="text-sm font-medium text-neutral-900">Logo (opsional)</label>
        {#if currentLogo && !$form.remove_logo && !$form.logo}
            <img src={currentLogo} alt="Logo saat ini" class="h-16 w-auto max-w-48 rounded border border-neutral-200 bg-white object-contain p-1" />
        {/if}
        <input id="logo" type="file" accept="image/jpeg,image/png,image/webp" onchange={pick}
            aria-describedby={$form.errors.logo ? 'logo-error' : 'logo-hint'} aria-invalid={$form.errors.logo ? 'true' : undefined}
            class="text-sm file:mr-2 file:rounded-md file:border file:border-neutral-300 file:bg-white file:px-2 file:py-1" />
        {#if $form.errors.logo}
            <p id="logo-error" class="text-sm text-red-700">{$form.errors.logo}</p>
        {:else}
            <p id="logo-hint" class="text-xs text-neutral-500">JPEG, PNG, atau WebP. Disimpan sebagai WebP maksimal 400 px.</p>
        {/if}
        {#if currentLogo && !$form.logo}
            <label class="flex items-center gap-2 text-sm text-neutral-800">
                <input type="checkbox" bind:checked={$form.remove_logo} />
                Hapus logo
            </label>
        {/if}
    </div>

    <div>
        <button type="submit" disabled={$form.processing}
            class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-60">
            {submitLabel}
        </button>
    </div>
</form>
