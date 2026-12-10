<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import type { AdminProductImage, AdminVariantRow } from '../types';
    import ProductImageCard from './ProductImageCard.svelte';

    interface Props {
        productId: number;
        images: AdminProductImage[];
        variants: AdminVariantRow[];
        /** Error dari hapus/urutkan (lewat props halaman). */
        error?: string;
    }

    let { productId, images, variants, error }: Props = $props();

    const form = useForm<{ image: File | null; alt: string; variant_id: string }>({
        image: null,
        alt: '',
        variant_id: '',
    });

    let errors = $derived($form.errors as Record<string, string | undefined>);
    // Upload yang gagal mengisi error form dan error halaman dengan pesan sama; tampilkan sekali.
    let imageError = $derived(errors.image ?? error);
    let fileInput: HTMLInputElement | undefined = $state();
    let reordering = $state(false);

    function pick(event: Event) {
        $form.image = (event.currentTarget as HTMLInputElement).files?.[0] ?? null;
    }

    function upload(event: SubmitEvent) {
        event.preventDefault();
        $form
            .transform((data) => ({ ...data, variant_id: data.variant_id === '' ? null : Number(data.variant_id) }))
            .post(`/admin/products/${productId}/images`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    $form.reset();
                    if (fileInput) fileInput.value = '';
                },
            });
    }

    function move(index: number, direction: -1 | 1) {
        const ids = images.map((image) => image.id);
        const target = index + direction;
        [ids[index], ids[target]] = [ids[target], ids[index]];

        router.put(`/admin/products/${productId}/images/order`, { ids }, {
            preserveScroll: true,
            onStart: () => (reordering = true),
            onFinish: () => (reordering = false),
        });
    }
</script>

<section aria-labelledby="images-heading" class="grid gap-4 rounded-lg border border-neutral-200 bg-white p-6">
    <div class="grid gap-1">
        <h2 id="images-heading" class="text-base font-semibold text-neutral-900">Foto ({images.length})</h2>
        <p class="text-sm text-neutral-600">
            Foto pertama menjadi foto utama. Foto bisa dikhususkan untuk satu varian agar galeri berganti saat pembeli memilih warna.
        </p>
    </div>

    {#if imageError}
        <p role="alert" class="text-sm text-red-700">{imageError}</p>
    {/if}

    {#if images.length === 0}
        <p class="rounded-md border border-dashed border-neutral-300 p-4 text-sm text-neutral-600">Belum ada foto.</p>
    {:else}
        <ol class="grid gap-3">
            {#each images as image, index (image.id)}
                <ProductImageCard {image} {variants} position={index + 1} total={images.length}
                    busy={reordering} onmove={(direction) => move(index, direction)} />
            {/each}
        </ol>
    {/if}

    <form class="grid gap-3 border-t border-neutral-200 pt-4" onsubmit={upload} novalidate>
        <h3 class="text-sm font-semibold text-neutral-900">Unggah foto</h3>
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="grid gap-1.5">
                <label for="upload-image" class="text-sm font-medium text-neutral-800">File</label>
                <input bind:this={fileInput} id="upload-image" type="file" accept="image/jpeg,image/png,image/webp" onchange={pick}
                    aria-describedby="upload-image-hint"
                    class="text-sm file:mr-2 file:rounded-md file:border file:border-neutral-300 file:bg-white file:px-2 file:py-1" />
                <p id="upload-image-hint" class="text-xs text-neutral-500">JPEG, PNG, atau WebP. Disimpan sebagai WebP.</p>
            </div>
            <div class="grid content-start gap-1.5">
                <label for="upload-alt" class="text-sm font-medium text-neutral-800">Teks alt (opsional)</label>
                <input id="upload-alt" type="text" maxlength="160" bind:value={$form.alt} placeholder="Nama produk"
                    aria-invalid={errors.alt ? 'true' : undefined}
                    class="rounded-md border border-neutral-300 px-3 py-2 text-sm aria-invalid:border-red-600" />
                {#if errors.alt}<p role="alert" class="text-xs text-red-700">{errors.alt}</p>{/if}
            </div>
            <div class="grid content-start gap-1.5">
                <label for="upload-variant" class="text-sm font-medium text-neutral-800">Khusus varian</label>
                <select id="upload-variant" bind:value={$form.variant_id}
                    aria-invalid={errors.variant_id ? 'true' : undefined}
                    class="rounded-md border border-neutral-300 px-3 py-2 text-sm aria-invalid:border-red-600">
                    <option value="">Semua varian</option>
                    {#each variants as variant (variant.id)}
                        <option value={String(variant.id)}>{variant.sku}{variant.label ? ` — ${variant.label}` : ''}</option>
                    {/each}
                </select>
                {#if errors.variant_id}<p role="alert" class="text-xs text-red-700">{errors.variant_id}</p>{/if}
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" disabled={$form.processing || $form.image === null}
                class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-50">
                Unggah
            </button>
            {#if $form.progress}
                <progress max="100" value={$form.progress.percentage} class="h-2 w-40">{$form.progress.percentage}%</progress>
            {/if}
        </div>
    </form>
</section>
