<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import BrandForm from '../../../components/BrandForm.svelte';
    import type { AdminBrand, BrandFormData } from '../../../types';

    let { brand }: { brand: AdminBrand } = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<BrandFormData>({ name: brand.name, slug: brand.slug, logo: null, remove_logo: false });

    // PHP tidak membaca multipart pada PUT: kirim POST dengan _method=put.
    function save() {
        $form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/brands/${brand.id}`, { forceFormData: true });
    }
</script>

<AdminLayout title={brand.name}>
    <BrandForm {form} submitLabel="Simpan perubahan" currentLogo={brand.logo_url} onsubmit={save} />
</AdminLayout>
