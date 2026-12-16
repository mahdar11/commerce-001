<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import type { AdminSharedProps } from '@/types/admin';
    import ProductForm from '../../../components/ProductForm.svelte';
    import ProductImages from '../../../components/ProductImages.svelte';
    import ProductStatusPanel from '../../../components/ProductStatusPanel.svelte';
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
        activation: { can_activate: boolean; can_deactivate: boolean; missing: string[] };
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

        <ProductStatusPanel
            productId={product.id}
            status={product.status}
            statusLabel={product.status_label}
            {activation}
            error={errors.activation}
        />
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
