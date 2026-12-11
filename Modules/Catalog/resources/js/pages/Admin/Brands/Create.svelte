<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import BrandForm from '../../../components/BrandForm.svelte';
    import type { BrandFormData } from '../../../types';

    const form = useForm<BrandFormData>({ name: '', slug: '', logo: null, remove_logo: false });
</script>

<AdminLayout title="Tambah brand">
    <BrandForm {form} submitLabel="Simpan brand" onsubmit={() => $form.post('/admin/brands', { forceFormData: true })} />
</AdminLayout>
