<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import TagForm from '../../../components/TagForm.svelte';
    import type { AdminTag, TagFormData } from '../../../types';

    let { tag }: { tag: AdminTag } = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<TagFormData>({ name: tag.name, slug: tag.slug, show_badge: tag.show_badge, home_position: tag.home_position ?? '' });
</script>

<AdminLayout title={tag.name}>
    <TagForm {form} submitLabel="Simpan perubahan" onsubmit={() => $form.put(`/admin/tags/${tag.id}`)} />
</AdminLayout>
