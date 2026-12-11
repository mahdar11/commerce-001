<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import ProductForm from '../../../components/ProductForm.svelte';
    import type { ProductFormData, ProductFormOptions } from '../../../types';

    interface Props {
        options: ProductFormOptions;
    }

    let { options }: Props = $props();

    const form = useForm<ProductFormData>({ name: '', code: '', slug: '', category_id: null, size_chart_id: null, brand_id: null, tag_ids: [] });
</script>

<AdminLayout title="Tambah produk">
    <p class="text-sm text-neutral-600">Produk baru disimpan sebagai draf. Varian, foto, dan aktivasi diatur setelah disimpan.</p>
    <ProductForm {form} {options} submitLabel="Simpan draf" onsubmit={() => $form.post('/admin/products')} />
</AdminLayout>
