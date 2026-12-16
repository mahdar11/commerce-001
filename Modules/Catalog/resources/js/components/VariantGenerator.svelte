<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import type { AttributeOption } from '../types';

    interface Props {
        productId: number;
        attributes: AttributeOption[];
        canSetPrice: boolean;
    }

    let { productId, attributes, canSetPrice }: Props = $props();

    const form = useForm<{ attribute_value_ids: number[]; price: string; weight_g: string }>({
        attribute_value_ids: [],
        price: '',
        weight_g: '',
    });

    // Pratinjau jumlah SKU: hasil kali jumlah nilai terpilih per atribut yang dipakai.
    let combinations = $derived.by(() => {
        const counts = attributes
            .map((attribute) => attribute.values.filter((v) => $form.attribute_value_ids.includes(v.id)).length)
            .filter((count) => count > 0);

        return counts.length === 0 ? 0 : counts.reduce((total, count) => total * count, 1);
    });

    let errors = $derived($form.errors as Record<string, string | undefined>);

    function toggle(id: number, checked: boolean) {
        $form.attribute_value_ids = checked
            ? [...$form.attribute_value_ids, id]
            : $form.attribute_value_ids.filter((value) => value !== id);
    }

    function submit(event: SubmitEvent) {
        event.preventDefault();
        $form.post(`/admin/products/${productId}/variants`, {
            preserveScroll: true,
            onSuccess: () => $form.reset('attribute_value_ids'),
        });
    }
</script>

<section aria-labelledby="generator-heading" class="grid gap-4 rounded-lg border border-neutral-200 bg-white p-6">
    <div class="grid gap-1">
        <h2 id="generator-heading" class="text-base font-semibold text-neutral-900">Buat varian</h2>
        <p class="text-sm text-neutral-600">
            Pilih ukuran dan warna; satu SKU dibuat untuk setiap kombinasi. Kombinasi yang sudah ada dilewati; yang pernah dihapus dibuat lagi.
        </p>
    </div>

    {#if !canSetPrice}
        <p class="text-sm text-neutral-700">Membuat varian ikut menetapkan harga, jadi butuh izin ubah harga.</p>
    {:else if attributes.length === 0}
        <p class="text-sm text-neutral-700">Belum ada atribut. Jalankan seeder atribut atau tambahkan ukuran dan warna dulu.</p>
    {:else}
        <form class="grid gap-4" onsubmit={submit} novalidate>
            {#each attributes as attribute (attribute.id)}
                <fieldset class="grid gap-2">
                    <legend class="text-sm font-medium text-neutral-800">{attribute.name}</legend>
                    <div class="flex flex-wrap gap-2">
                        {#each attribute.values as value (value.id)}
                            <label class="flex items-center gap-1.5 rounded-md border border-neutral-300 px-2.5 py-1.5 text-sm has-[:checked]:border-neutral-900 has-[:checked]:bg-neutral-900 has-[:checked]:text-white">
                                <input
                                    type="checkbox"
                                    class="sr-only"
                                    checked={$form.attribute_value_ids.includes(value.id)}
                                    onchange={(event) => toggle(value.id, (event.currentTarget as HTMLInputElement).checked)}
                                />
                                {value.label}
                            </label>
                        {/each}
                    </div>
                </fieldset>
            {/each}
            {#if errors.attribute_value_ids}
                <p role="alert" class="text-sm text-red-700">{errors.attribute_value_ids}</p>
            {/if}

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <label for="generator-price" class="text-sm font-medium text-neutral-800">Harga awal (Rp)</label>
                    <input id="generator-price" type="number" min="0" step="1" inputmode="numeric" bind:value={$form.price}
                        aria-invalid={errors.price ? 'true' : undefined}
                        class="rounded-md border border-neutral-300 px-3 py-2 text-sm aria-[invalid=true]:border-red-600" />
                    {#if errors.price}<p role="alert" class="text-sm text-red-700">{errors.price}</p>{/if}
                </div>
                <div class="grid gap-1.5">
                    <label for="generator-weight" class="text-sm font-medium text-neutral-800">Berat (gram)</label>
                    <input id="generator-weight" type="number" min="1" step="1" inputmode="numeric" bind:value={$form.weight_g}
                        aria-invalid={errors.weight_g ? 'true' : undefined}
                        class="rounded-md border border-neutral-300 px-3 py-2 text-sm aria-[invalid=true]:border-red-600" />
                    {#if errors.weight_g}<p role="alert" class="text-sm text-red-700">{errors.weight_g}</p>{/if}
                </div>
            </div>

            {#if errors.variants}
                <p role="alert" class="text-sm text-red-700">{errors.variants}</p>
            {/if}

            <div class="flex items-center gap-3">
                <button type="submit" disabled={$form.processing || combinations === 0}
                    class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:opacity-50">
                    Buat varian
                </button>
                <span class="text-sm text-neutral-600" aria-live="polite">{combinations} kombinasi</span>
            </div>
        </form>
    {/if}
</section>
