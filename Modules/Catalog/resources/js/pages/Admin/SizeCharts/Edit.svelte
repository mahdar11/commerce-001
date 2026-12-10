<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import SizeChartForm from '../../../components/SizeChartForm.svelte';
    import type { SizeChartFormData } from '../../../types';

    interface Props {
        sizeChart: SizeChartFormData & { id: number; products_count: number };
    }

    let { sizeChart }: Props = $props();

    // svelte-ignore state_referenced_locally
    const form = useForm<SizeChartFormData>({
        name: sizeChart.name,
        columns: [...sizeChart.columns],
        rows: sizeChart.rows.map((row) => [...row]),
    });
</script>

<AdminLayout title={sizeChart.name}>
    {#if sizeChart.products_count > 0}
        <p class="text-sm text-neutral-700">
            Dipakai {sizeChart.products_count} produk. Perubahan langsung tampil di halaman produk tersebut.
        </p>
    {/if}
    <SizeChartForm {form} submitLabel="Simpan perubahan" onsubmit={() => $form.put(`/admin/size-charts/${sizeChart.id}`)} />
</AdminLayout>
