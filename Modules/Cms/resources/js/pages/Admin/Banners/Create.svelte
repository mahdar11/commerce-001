<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import BannerForm from '../../../components/BannerForm.svelte';
    import type { BannerFormData } from '../../../types';

    const form = useForm<BannerFormData>({ title: '', link_url: '', image: null, starts_at: '', ends_at: '', sort_order: '0', is_active: true });
</script>

<AdminLayout title="Tambah banner">
    <BannerForm {form} submitLabel="Simpan banner" onsubmit={() => $form.post('/admin/banners', { forceFormData: true })} />
</AdminLayout>
