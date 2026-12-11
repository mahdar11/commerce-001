<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import TagForm from '../../../components/TagForm.svelte';
    import type { TagFormData } from '../../../types';

    const form = useForm<TagFormData>({ name: '', slug: '', show_badge: false, home_position: '' });
</script>

<AdminLayout title="Tambah tag">
    <TagForm {form} submitLabel="Simpan tag" onsubmit={() => $form.post('/admin/tags')} />
</AdminLayout>
