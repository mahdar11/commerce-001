<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import { confirmDialog } from '@/lib/dialog';
    import type { AdminProductImage, AdminVariantRow } from '../types';

    interface Props {
        image: AdminProductImage;
        position: number;
        total: number;
        variants: AdminVariantRow[];
        onmove: (direction: -1 | 1) => void;
        busy: boolean;
    }

    let { image, position, total, variants, onmove, busy }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm({
        alt: image.alt,
        variant_id: image.variant_id === null ? '' : String(image.variant_id),
    });

    let errors = $derived($form.errors as Record<string, string | undefined>);
    let deleting = $state(false);

    function save(event: SubmitEvent) {
        event.preventDefault();
        $form
            .transform((data) => ({ ...data, variant_id: data.variant_id === '' ? null : Number(data.variant_id) }))
            .patch(`/admin/images/${image.id}`, {
                preserveScroll: true,
                onSuccess: () => $form.defaults(),
            });
    }

    async function remove() {
        if (!(await confirmDialog({ title: `Hapus foto ke-${position}?`, text: 'File fotonya ikut dihapus.', confirmText: 'Hapus foto', danger: true }))) {
            return;
        }

        router.delete(`/admin/images/${image.id}`, {
            preserveScroll: true,
            onStart: () => (deleting = true),
            onFinish: () => (deleting = false),
        });
    }
</script>

<li class="grid gap-3 rounded-lg border border-neutral-200 p-3 sm:grid-cols-[8rem_minmax(0,1fr)]">
    <img src={image.url} alt={image.alt} loading="lazy" width="128" height="160"
        class="aspect-[4/5] w-32 rounded-md bg-neutral-100 object-cover" />

    <form class="grid content-start gap-2" onsubmit={save} novalidate>
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-neutral-800">Foto {position}{position === 1 ? ' (utama)' : ''}</span>
            <div class="flex gap-1">
                <button type="button" onclick={() => onmove(-1)} disabled={busy || position === 1}
                    class="rounded-md border border-neutral-300 px-2 py-1 text-xs hover:bg-neutral-100 disabled:opacity-40">
                    Naik <span class="sr-only">foto {position}</span>
                </button>
                <button type="button" onclick={() => onmove(1)} disabled={busy || position === total}
                    class="rounded-md border border-neutral-300 px-2 py-1 text-xs hover:bg-neutral-100 disabled:opacity-40">
                    Turun <span class="sr-only">foto {position}</span>
                </button>
            </div>
        </div>

        <label for="alt-{image.id}" class="text-xs font-medium text-neutral-700">Teks alt</label>
        <input id="alt-{image.id}" type="text" maxlength="160" bind:value={$form.alt}
            aria-invalid={errors.alt ? 'true' : undefined}
            aria-describedby={errors.alt ? `alt-${image.id}-error` : undefined}
            class="rounded-md border border-neutral-300 px-2 py-1.5 text-sm aria-invalid:border-red-600" />
        {#if errors.alt}<p id="alt-{image.id}-error" role="alert" class="text-xs text-red-700">{errors.alt}</p>{/if}

        <label for="variant-{image.id}" class="text-xs font-medium text-neutral-700">Khusus varian</label>
        <select id="variant-{image.id}" bind:value={$form.variant_id}
            aria-invalid={errors.variant_id ? 'true' : undefined}
            class="rounded-md border border-neutral-300 px-2 py-1.5 text-sm aria-invalid:border-red-600">
            <option value="">Semua varian</option>
            {#each variants as variant (variant.id)}
                <option value={String(variant.id)}>{variant.sku}{variant.label ? ` — ${variant.label}` : ''}</option>
            {/each}
        </select>
        {#if errors.variant_id}<p role="alert" class="text-xs text-red-700">{errors.variant_id}</p>{/if}

        <div class="flex gap-2 pt-1">
            <button type="submit" disabled={$form.processing || !$form.isDirty}
                class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 disabled:opacity-50">
                Simpan <span class="sr-only">foto {position}</span>
            </button>
            <button type="button" onclick={remove} disabled={deleting}
                class="rounded-md border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-50">
                Hapus <span class="sr-only">foto {position}</span>
            </button>
        </div>
    </form>
</li>
