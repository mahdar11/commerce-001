<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import BannerForm from '../../../components/BannerForm.svelte';
    import type { AdminBanner, BannerFormData } from '../../../types';

    let { banner }: { banner: AdminBanner } = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<BannerFormData>({
        title: banner.title,
        link_url: banner.link_url ?? '',
        image: null,
        starts_at: banner.starts_at ?? '',
        ends_at: banner.ends_at ?? '',
        sort_order: String(banner.sort_order),
        is_active: banner.is_active,
    });

    // PHP tidak membaca multipart pada PUT: kirim POST dengan _method=put.
    function save() {
        $form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/banners/${banner.id}`, { forceFormData: true });
    }
</script>

<AdminLayout title={banner.title}>
    <BannerForm {form} submitLabel="Simpan perubahan" currentImage={banner.image_url} onsubmit={save} />
</AdminLayout>
