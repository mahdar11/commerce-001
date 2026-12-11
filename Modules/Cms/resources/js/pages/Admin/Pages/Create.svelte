<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import PageForm from '../../../components/PageForm.svelte';
    import type { PageFormData } from '../../../types';

    const form = useForm<PageFormData>({ title: '', slug: '', body: '', meta_title: '', meta_description: '', is_published: false });
</script>

<AdminLayout title="Tambah halaman">
    <PageForm {form} submitLabel="Simpan halaman" onsubmit={() => $form.post('/admin/pages')} />
</AdminLayout>
