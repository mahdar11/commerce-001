<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import ProductForm from '../../../components/ProductForm.svelte';
    import type { ProductFormData, ProductFormOptions } from '../../../types';

    interface Props {
        product: ProductFormData & {
            id: number;
            status: 'draft' | 'active' | 'archived';
            status_label: string;
            slug_locked: boolean;
            code_locked: boolean;
        };
        activation: { can_activate: boolean; missing: string[] };
        options: ProductFormOptions;
        errors?: { activation?: string };
    }

    let { product, activation, options, errors = {} }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<ProductFormData>({
        name: product.name,
        code: product.code ?? '',
        slug: product.slug,
        category_id: product.category_id,
        size_chart_id: product.size_chart_id,
    });

    let activating = $state(false);

    function activate() {
        router.post(`/admin/products/${product.id}/activate`, {}, {
            preserveScroll: true,
            onStart: () => (activating = true),
            onFinish: () => (activating = false),
        });
    }
</script>

<AdminLayout title={product.name}>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <ProductForm
            {form}
            {options}
            submitLabel="Simpan perubahan"
            slugLocked={product.slug_locked}
            codeLocked={product.code_locked}
            onsubmit={() => $form.put(`/admin/products/${product.id}`, { preserveScroll: true })}
        />

        <aside aria-labelledby="activation-heading" class="grid content-start gap-3 rounded-lg border border-neutral-200 bg-white p-6">
            <h2 id="activation-heading" class="text-base font-semibold text-neutral-900">Status: {product.status_label}</h2>

            {#if activation.can_activate}
                {#if activation.missing.length > 0}
                    <p class="text-sm text-neutral-700">Lengkapi dulu sebelum produk bisa aktif:</p>
                    <ul class="grid list-disc gap-1 pl-5 text-sm text-neutral-700">
                        {#each activation.missing as item (item)}
                            <li>{item}</li>
                        {/each}
                    </ul>
                {:else}
                    <p class="text-sm text-neutral-700">Semua syarat terpenuhi. Produk siap ditampilkan di toko.</p>
                {/if}

                {#if errors.activation}
                    <p role="alert" class="text-sm text-red-700">{errors.activation}</p>
                {/if}

                <button
                    type="button"
                    onclick={activate}
                    disabled={activating || activation.missing.length > 0}
                    class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Aktifkan produk
                </button>
            {:else}
                <p class="text-sm text-neutral-700">Hanya produk draf yang bisa diaktifkan.</p>
            {/if}
        </aside>
    </div>
</AdminLayout>
