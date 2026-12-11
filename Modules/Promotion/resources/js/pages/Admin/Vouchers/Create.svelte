<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import VoucherForm from '../../../components/VoucherForm.svelte';
    import type { CategoryOption, VoucherFormData } from '../../../types';

    let { categories }: { categories: CategoryOption[] } = $props();

    const form = useForm<VoucherFormData>({
        code: '', type: 'fixed', value: '', max_discount: '', min_subtotal: '', quota: '', per_customer_limit: '1',
        starts_at: '', ends_at: '', category_ids: [], for_resellers: false, is_active: true,
    });
</script>

<AdminLayout title="Tambah voucher">
    <VoucherForm {form} {categories} submitLabel="Simpan voucher" onsubmit={() => $form.post('/admin/vouchers')} />
</AdminLayout>
