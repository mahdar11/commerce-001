<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import SizeChartForm from '../../../components/SizeChartForm.svelte';
    import { emptyTable } from '../../../lib/sizeChartTable';
    import type { SizeChartFormData } from '../../../types';

    const form = useForm<SizeChartFormData>({ name: '', ...emptyTable() });
</script>

<AdminLayout title="Tambah size chart">
    <SizeChartForm {form} submitLabel="Simpan size chart" onsubmit={() => $form.post('/admin/size-charts')} />
</AdminLayout>
