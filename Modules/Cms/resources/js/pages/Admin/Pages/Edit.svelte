<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import PageForm from '../../../components/PageForm.svelte';
    import type { AdminPage, PageFormData } from '../../../types';

    let { page }: { page: AdminPage } = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<PageFormData>({
        title: page.title,
        slug: page.slug,
        body: page.body,
        meta_title: page.meta_title ?? '',
        meta_description: page.meta_description ?? '',
        is_published: page.is_published,
    });
</script>

<AdminLayout title={page.title}>
    {#snippet actions()}
        {#if page.is_published}
            <a href={`/info/${page.slug}`} target="_blank" rel="noopener" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Lihat di toko</a>
        {/if}
    {/snippet}
    <PageForm {form} submitLabel="Simpan perubahan" slugLocked={page.required} onsubmit={() => $form.put(`/admin/pages/${page.id}`)} />
</AdminLayout>
