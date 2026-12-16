<script lang="ts">
    import { Link, page, router, useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import type { AdminSharedProps } from '@/types/admin';
    import ProductForm from '../../../components/ProductForm.svelte';
    import ProductImages from '../../../components/ProductImages.svelte';
    import VariantGenerator from '../../../components/VariantGenerator.svelte';
    import VariantRow from '../../../components/VariantRow.svelte';
    import type { AdminProductImage, AdminVariantRow, AttributeOption, ProductFormData, ProductFormOptions } from '../../../types';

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
        variants: AdminVariantRow[];
        images: AdminProductImage[];
        attributes: AttributeOption[];
        errors?: { activation?: string; image?: string; variant?: string };
    }

    let { product, activation, options, variants, images, attributes, errors = {} }: Props = $props();

    // Hanya untuk tampilan; server tetap memeriksa izin catalog.price.
    let canEditPrice = $derived(
        ($page.props as unknown as AdminSharedProps).auth?.admin?.permissions.includes('catalog.price') ?? false,
    );
    let canEditResellerPrice = $derived(
        ($page.props as unknown as AdminSharedProps).auth?.admin?.permissions.includes('resellers.price') ?? false,
    );

    // svelte-ignore state_referenced_locally
    const form = useForm<ProductFormData>({
        name: product.name,
        code: product.code ?? '',
        slug: product.slug,
        category_id: product.category_id,
        size_chart_id: product.size_chart_id,
        brand_id: product.brand_id,
        tag_ids: product.tag_ids ?? [],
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

    <ProductImages productId={product.id} {images} {variants} error={errors.image} />

    <section aria-labelledby="variants-heading" class="grid gap-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="variants-heading" class="text-lg font-semibold text-neutral-900">Varian ({variants.length})</h2>
            {#if canEditResellerPrice && variants.length > 0}
                <Link href="/admin/products/{product.id}/group-prices" class="text-sm font-medium text-neutral-900 underline underline-offset-2">
                    Atur harga reseller
                </Link>
            {/if}
        </div>
        {#if errors.variant}
            <p role="alert" class="text-sm text-red-700">{errors.variant}</p>
        {/if}
        {#if variants.length === 0}
            <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-6 text-sm text-neutral-600">
                Belum ada varian. Buat dari pilihan ukuran dan warna di bawah.
            </p>
        {:else}
            <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">SKU</th>
                            <th scope="col" class="px-4 py-3 font-medium">Harga (Rp)</th>
                            <th scope="col" class="px-4 py-3 font-medium">Harga coret (Rp)</th>
                            <th scope="col" class="px-4 py-3 font-medium">Berat (g)</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        {#each variants as variant (variant.id)}
                            <VariantRow {variant} {canEditPrice} canDelete={product.status === 'draft'} />
                        {/each}
                    </tbody>
                </table>
            </div>
        {/if}
    </section>

    <VariantGenerator productId={product.id} {attributes} canSetPrice={canEditPrice} />
</AdminLayout>
