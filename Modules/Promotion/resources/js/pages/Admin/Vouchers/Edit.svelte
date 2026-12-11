<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import VoucherForm from '../../../components/VoucherForm.svelte';
    import type { AdminVoucher, CategoryOption, VoucherFormData } from '../../../types';

    let { voucher, categories }: { voucher: AdminVoucher; categories: CategoryOption[] } = $props();

    const text = (value: number | null) => (value === null ? '' : String(value));

    // svelte-ignore state_referenced_locally
    const form = useForm<VoucherFormData>({
        code: voucher.code,
        type: voucher.type,
        value: text(voucher.value),
        max_discount: text(voucher.max_discount),
        min_subtotal: voucher.min_subtotal === 0 ? '' : text(voucher.min_subtotal),
        quota: text(voucher.quota),
        per_customer_limit: text(voucher.per_customer_limit),
        starts_at: voucher.starts_at ?? '',
        ends_at: voucher.ends_at ?? '',
        category_ids: voucher.category_ids,
        for_resellers: voucher.for_resellers,
        is_active: voucher.is_active,
    });
</script>

<AdminLayout title={`Voucher ${voucher.code}`}>
    <VoucherForm {form} {categories} usedCount={voucher.used_count} submitLabel="Simpan perubahan" onsubmit={() => $form.put(`/admin/vouchers/${voucher.id}`)} />
</AdminLayout>
