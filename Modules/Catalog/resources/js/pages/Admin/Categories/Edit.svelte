<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import CategoryForm from '../../../components/CategoryForm.svelte';
    import type { CategoryFormData, CategoryGender } from '../../../types';

    interface Props {
        category: CategoryFormData & { id: number };
        parents: { id: number; label: string }[];
        genders: CategoryGender[];
    }

    let { category, parents, genders }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<CategoryFormData>({
        name: category.name,
        slug: category.slug,
        parent_id: category.parent_id,
        gender: category.gender,
        sort_order: category.sort_order,
        is_active: category.is_active,
        requires_size_chart: category.requires_size_chart,
    });
</script>

<AdminLayout title={category.name}>
    <CategoryForm {form} {parents} {genders} submitLabel="Simpan perubahan"
        onsubmit={() => $form.put(`/admin/categories/${category.id}`)} />
</AdminLayout>
