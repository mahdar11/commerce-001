<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { formatRupiah } from '@/lib/money';
    import { printLabels } from '../../../lib/labels';
    import { statusTone } from '../../../types';

    interface Row {
        ulid: string;
        number: string;
        created_at: string;
        status: string;
        status_label: string;
        recipient: string;
        grand_total: number;
        item_count: number;
        awb_number: string | null;
        awb_failed: boolean;
        complaint_open: boolean;
        label_ready: boolean;
    }

    interface Props {
        filters: { status: string | null; q: string };
        orders: { data: Row[]; total: number; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
        counts: Record<string, number>;
        can_print_labels: boolean;
        can_view_archive?: boolean;
    }

    let { filters, orders, counts, can_print_labels, can_view_archive = false }: Props = $props();

    const MAX_LABELS = 50;
    let selected = $state<string[]>([]);
    let printing = $state(false);
    let labelError = $state<string | null>(null);

    let printable = $derived(orders.data.filter((order) => order.label_ready).map((order) => order.ulid));
    let allSelected = $derived(printable.length > 0 && printable.every((ulid) => selected.includes(ulid)));

    function toggleAll() {
        selected = allSelected ? [] : printable.slice(0, MAX_LABELS);
    }

    async function printSelected() {
        printing = true;
        labelError = await printLabels(selected);
        printing = false;
    }

    // svelte-ignore state_referenced_locally
    let search = $state(filters.q);

    // Urutan kerja gudang: perlu diproses dulu, lalu resi gagal, diproses, dikirim.
    let tabs = $derived<{ status: string | null; label: string }[]>([
        { status: 'paid', label: 'Perlu diproses' },
        { status: 'awb_failed', label: 'Resi gagal' },
        { status: 'complaint', label: 'Komplain' },
        { status: 'processing', label: 'Diproses' },
        { status: 'shipped', label: 'Dikirim' },
        { status: 'delivery_failed', label: 'Gagal kirim' },
        { status: 'delivered', label: 'Diterima' },
        { status: 'completed', label: 'Selesai' },
        { status: 'pending_payment', label: 'Menunggu bayar' },
        { status: 'cancelled', label: 'Dibatalkan' },
        { status: 'expired', label: 'Kedaluwarsa' },
        { status: null, label: 'Semua' },
        // Pesanan milik akun yang sudah dihapus.
        ...(can_view_archive ? [{ status: 'archived', label: 'Arsip' }] : []),
    ]);

    function href(status: string | null, q: string): string {
        const parts = [status ? `status=${encodeURIComponent(status)}` : '', q ? `q=${encodeURIComponent(q)}` : ''].filter(Boolean);

        return parts.length > 0 ? `/admin/orders?${parts.join('&')}` : '/admin/orders';
    }

    function submitSearch(event: SubmitEvent) {
        event.preventDefault();
        router.get(href(filters.status, search.trim()), {}, { preserveState: true });
    }
</script>

<AdminLayout title="Pesanan">
    <nav aria-label="Status pesanan" class="flex flex-wrap gap-2">
        {#each tabs as tab (tab.label)}
            <Link href={href(tab.status, filters.q)} aria-current={filters.status === tab.status ? 'page' : undefined}
                class="flex items-center gap-1.5 rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 aria-[current=page]:border-neutral-900 aria-[current=page]:bg-neutral-900 aria-[current=page]:text-white">
                {tab.label}
                {#if tab.status && counts[tab.status]}
                    <span class="rounded-full px-1.5 text-xs {tab.status === 'awb_failed' || tab.status === 'complaint' ? 'bg-red-600 text-white' : 'bg-neutral-200 text-neutral-800'}">{counts[tab.status]}</span>
                {/if}
            </Link>
        {/each}
    </nav>

    <form onsubmit={submitSearch} class="flex flex-wrap items-end gap-2" role="search">
        <label class="grid gap-1 text-sm font-medium text-neutral-900">
            Cari nomor pesanan atau penerima
            <input type="search" bind:value={search} maxlength="100" class="w-72 rounded-md border border-neutral-300 px-3 py-2 font-normal" />
        </label>
        <button type="submit" class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium hover:bg-neutral-100">Cari</button>
    </form>

    {#if can_print_labels && printable.length > 0}
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <button type="button" onclick={printSelected} disabled={selected.length === 0 || printing}
                class="rounded-md bg-neutral-900 px-4 py-2 font-medium text-white hover:bg-neutral-800 disabled:bg-neutral-400">
                {printing ? 'Menyiapkan label…' : `Cetak label terpilih (${selected.length})`}
            </button>
            <span class="text-neutral-600">Maksimal {MAX_LABELS} label sekali cetak. PDF dibuka di tab baru.</span>
        </div>
        {#if labelError}
            <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{labelError}</p>
        {/if}
    {/if}

    {#if orders.data.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Tidak ada pesanan.</p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-neutral-600">
                    <tr>
                        {#if can_print_labels}
                            <th scope="col" class="w-10 px-4 py-3">
                                <input type="checkbox" checked={allSelected} onchange={toggleAll} disabled={printable.length === 0}
                                    aria-label="Pilih semua pesanan yang labelnya siap" class="size-4" />
                            </th>
                        {/if}
                        <th scope="col" class="px-4 py-3 font-medium">Pesanan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Penerima</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium">Resi</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody>
                    {#each orders.data as order (order.ulid)}
                        <tr class="border-b border-neutral-100 last:border-0">
                            {#if can_print_labels}
                                <td class="px-4 py-3">
                                    {#if order.label_ready}
                                        <input type="checkbox" value={order.ulid} bind:group={selected}
                                            disabled={!selected.includes(order.ulid) && selected.length >= MAX_LABELS}
                                            aria-label="Pilih {order.number} untuk cetak label" class="size-4" />
                                    {/if}
                                </td>
                            {/if}
                            <td class="px-4 py-3">
                                <Link href="/admin/orders/{order.ulid}" class="font-medium text-neutral-900 underline underline-offset-2">{order.number}</Link>
                                <div class="text-neutral-600">{formatDateTime(order.created_at)} · {order.item_count} barang</div>
                            </td>
                            <td class="px-4 py-3 text-neutral-900">{order.recipient}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full border px-2 py-0.5 text-xs font-medium {statusTone(order.status)}">{order.status_label}</span>
                                {#if order.complaint_open}
                                    <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-xs font-medium text-red-700">Komplain</span>
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                {#if order.awb_number}
                                    <span class="font-mono text-neutral-900">{order.awb_number}</span>
                                {:else if order.awb_failed}
                                    <span class="rounded bg-red-50 px-1.5 py-0.5 text-xs font-medium text-red-700">Gagal, isi manual</span>
                                {:else}
                                    <span class="text-neutral-500">—</span>
                                {/if}
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-neutral-900">{formatRupiah(order.grand_total)}</td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <nav aria-label="Halaman" class="flex items-center justify-between text-sm">
            {#if orders.prev_page_url}<Link href={orders.prev_page_url} class="font-medium underline underline-offset-2">← Sebelumnya</Link>{:else}<span></span>{/if}
            <span class="text-neutral-600">{orders.total} pesanan · halaman {orders.current_page} dari {orders.last_page}</span>
            {#if orders.next_page_url}<Link href={orders.next_page_url} class="font-medium underline underline-offset-2">Berikutnya →</Link>{:else}<span></span>{/if}
        </nav>
    {/if}
</AdminLayout>
