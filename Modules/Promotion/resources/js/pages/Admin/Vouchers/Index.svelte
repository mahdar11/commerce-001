<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { confirmDialog } from '@/lib/dialog';
    import { formatRupiah } from '@/lib/money';
    import { voucherBenefit } from '../../../lib/benefit';
    import type { AdminVoucherRow } from '../../../types';

    let { vouchers }: { vouchers: AdminVoucherRow[] } = $props();

    function period(voucher: AdminVoucherRow): string {
        if (!voucher.starts_at && !voucher.ends_at) {
            return 'Tanpa batas waktu';
        }

        return [
            voucher.starts_at ? `Mulai ${formatDateTime(voucher.starts_at)}` : null,
            voucher.ends_at ? `Selesai ${formatDateTime(voucher.ends_at)}` : null,
        ].filter(Boolean).join(' · ');
    }

    async function remove(voucher: AdminVoucherRow) {
        if (!(await confirmDialog({ title: `Hapus voucher ${voucher.code}?`, text: 'Pesanan yang sudah memakainya tidak berubah.', confirmText: 'Hapus voucher', danger: true }))) {
            return;
        }

        router.delete(`/admin/vouchers/${voucher.id}`, { preserveScroll: true });
    }
</script>

<AdminLayout title="Voucher">
    {#snippet actions()}
        <Link href="/admin/vouchers/create" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">Tambah voucher</Link>
    {/snippet}

    {#if vouchers.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Belum ada voucher.</p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                        <th scope="col" class="px-4 py-3 font-medium">Potongan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium">Masa berlaku</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Dipakai</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    {#each vouchers as voucher (voucher.id)}
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-neutral-900">{voucher.code}</p>
                                {#if voucher.for_resellers}<p class="text-neutral-600">Termasuk reseller</p>{/if}
                            </td>
                            <td class="px-4 py-3 text-neutral-900">
                                {voucherBenefit(voucher)}
                                {#if voucher.min_subtotal > 0}<p class="text-neutral-600">Min. {formatRupiah(voucher.min_subtotal)}</p>{/if}
                            </td>
                            <td class="px-4 py-3 {voucher.status === 'live' ? 'font-medium text-green-800' : 'text-neutral-700'}">{voucher.status_label}</td>
                            <td class="px-4 py-3 text-neutral-700">{period(voucher)}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums text-neutral-700">
                                {voucher.used_count}{voucher.quota === null ? '' : ` / ${voucher.quota}`}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link href={`/admin/vouchers/${voucher.id}/edit`} class="font-medium text-neutral-900 underline-offset-2 hover:underline">
                                    Ubah <span class="sr-only">{voucher.code}</span>
                                </Link>
                                <button type="button" onclick={() => remove(voucher)} class="ml-3 font-medium text-red-700 underline-offset-2 hover:underline">
                                    Hapus <span class="sr-only">{voucher.code}</span>
                                </button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</AdminLayout>
