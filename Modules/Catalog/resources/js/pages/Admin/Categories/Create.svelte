<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import CategoryForm from '../../../components/CategoryForm.svelte';
    import type { CategoryFormData, CategoryGender } from '../../../types';

    interface Props {
        parents: { id: number; label: string }[];
        genders: CategoryGender[];
    }

    let { parents, genders }: Props = $props();

    const form = useForm<CategoryFormData>({
        name: '',
        slug: '',
        parent_id: null,
        gender: 'unisex',
        sort_order: 0,
        is_active: true,
        requires_size_chart: true,
    });
</script>

<AdminLayout title="Tambah kategori">
    <CategoryForm {form} {parents} {genders} submitLabel="Simpan kategori" onsubmit={() => $form.post('/admin/categories')} />
</AdminLayout>
