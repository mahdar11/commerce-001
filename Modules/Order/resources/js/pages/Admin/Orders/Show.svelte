<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDate, formatDateTime } from '@/lib/datetime';
    import { confirmDialog } from '@/lib/dialog';
    import { formatRupiah } from '@/lib/money';
    import TrackingTimeline from '../../../components/TrackingTimeline.svelte';
    import { statusTone, type OrderComplaint, type OrderDetail, type TrackingRow } from '../../../types';

    interface AdminShipment {
        service_name: string;
        awb_number: string | null;
        status: string;
        status_label: string;
        awb_error: string | null;
        awb_failed_at: string | null;
        shipped_at: string | null;
        delivered_at: string | null;
        tracking: TrackingRow[];
    }

    interface HistoryRow {
        from_status: string | null;
        to_status: string;
        to_label: string;
        actor: string;
        reason: string | null;
        created_at: string | null;
    }

    interface Props {
        order: Omit<OrderDetail, 'shipment' | 'complaint' | 'can_complain_until' | 'invoice_url'> & {
            customer: { name: string; email: string } | null;
            shipment: AdminShipment | null;
            history: HistoryRow[];
            complaint: (OrderComplaint & { resolved_by: string | null }) | null;
            /** Akun pembelinya sudah dihapus; null = pesanan biasa. */
            archive?: { erase_on: string; erased: boolean } | null;
            /** Pesanan diterima tanpa komplain selesai sendiri pada waktu ini. */
            auto_complete_at: string | null;
        };
        actions: { process: boolean; manual_awb: boolean; ship: boolean; label: boolean; complete: boolean; cancel: boolean };
        errors?: { order?: string; awb_number?: string; reason?: string; note?: string };
    }

    let { order, actions, errors = {} }: Props = $props();

    let awbNumber = $state('');
    let cancelReason = $state('');
    let resolution = $state('');
    let busy = $state(false);

    const base = $derived(`/admin/orders/${order.ulid}`);
    let address = $derived(order.shipping_address);

    function post(path: string, data: Record<string, string> = {}, onSuccess?: () => void) {
        router.post(`${base}/${path}`, data, {
            preserveScroll: true,
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
            onSuccess,
        });
    }

    function processOrder() {
        post('process');
    }

    async function ship() {
        if (await confirmDialog({ title: `Tandai ${order.number} sudah diserahkan ke JNE?`, confirmText: 'Tandai dikirim' })) {
            post('ship');
        }
    }

    function saveAwb(event: SubmitEvent) {
        event.preventDefault();
        post('awb', { awb_number: awbNumber }, () => (awbNumber = ''));
    }

    let complaintOpen = $derived(order.complaint !== null && order.complaint.resolved_at === null);

    async function complete(event?: SubmitEvent) {
        event?.preventDefault();
        const dialog = complaintOpen
            ? { title: `Tandai komplain ${order.number} selesai?`, text: 'Pembeli melihat catatan penyelesaian dan menerima email pesanan selesai.' }
            : { title: `Tandai ${order.number} selesai?`, text: 'Pembeli menerima email pesanan selesai.' };
        if (await confirmDialog({ ...dialog, confirmText: 'Tandai selesai' })) {
            post('complete', complaintOpen ? { note: resolution } : {});
        }
    }

    async function cancel(event: SubmitEvent) {
        event.preventDefault();
        // "Kembali", bukan "Batal": jangan sampai tertukar dengan "Batalkan pesanan".
        if (await confirmDialog({
            title: `Batalkan ${order.number}?`, text: 'Stok yang ditahan dilepas dan link bayar dimatikan.',
            confirmText: 'Batalkan pesanan', cancelText: 'Kembali', danger: true,
        })) {
            post('cancel', { reason: cancelReason });
        }
    }
</script>

<AdminLayout title={order.number}>

    <div class="flex flex-wrap items-center gap-3 text-sm">
        <Link href="/admin/orders" class="text-neutral-600 underline underline-offset-2">← Semua pesanan</Link>
        <span class="rounded-full border px-3 py-1 font-medium {statusTone(order.status)}">{order.status_label}</span>
        <span class="text-neutral-600">Dibuat {formatDateTime(order.created_at)}</span>
    </div>

    {#if order.archive}
        <p class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {order.archive.erased
                ? 'Akun pembeli sudah dihapus dan data pribadinya sudah dihapus dari pesanan ini.'
                : `Akun pembeli sudah dihapus. Data pribadi di pesanan ini hanya disimpan untuk pembukuan dan dihapus otomatis mulai ${formatDate(order.archive.erase_on)}.`}
        </p>
    {/if}

    {#if errors.order}
        <p role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{errors.order}</p>
    {/if}

    {#if actions.process || actions.ship || actions.label}
        <section class="flex flex-wrap gap-3 rounded-lg border border-neutral-200 bg-white p-4" aria-label="Aksi">
            {#if actions.process}
                <button type="button" onclick={processOrder} disabled={busy}
                    class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:bg-neutral-400">
                    Mulai proses
                </button>
            {/if}
            {#if actions.ship}
                <button type="button" onclick={ship} disabled={busy}
                    class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800 disabled:bg-neutral-400">
                    Tandai diserahkan ke JNE
                </button>
            {/if}
            {#if actions.label}
                <a href="{base}/label" target="_blank" rel="noopener"
                    class="rounded-md border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-900 hover:bg-neutral-100">
                    Cetak label A6<span class="sr-only"> (membuka tab baru)</span>
                </a>
            {/if}
        </section>
    {/if}

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="grid content-start gap-6">
            <section class="grid gap-3 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-barang">
                <h2 id="judul-barang" class="font-semibold text-neutral-900">Barang</h2>
                <table class="w-full text-left">
                    <thead class="text-neutral-600">
                        <tr>
                            <th scope="col" class="py-1 font-medium">Produk</th>
                            <th scope="col" class="py-1 font-medium">SKU</th>
                            <th scope="col" class="py-1 text-right font-medium">Jumlah</th>
                            <th scope="col" class="py-1 text-right font-medium">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each order.items as item (item.variant_id)}
                            <tr class="border-t border-neutral-100">
                                <td class="py-2">{item.product_name}<div class="text-neutral-600">{item.variant_label}</div></td>
                                <td class="py-2 font-mono text-neutral-700">{item.sku}</td>
                                <td class="py-2 text-right">{item.qty} × {formatRupiah(item.unit_price)}</td>
                                <td class="py-2 text-right">{formatRupiah(item.line_total)}</td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
                <dl class="grid grid-cols-[1fr_auto] gap-1 border-t border-neutral-200 pt-3">
                    <dt class="text-neutral-600">Subtotal</dt><dd>{formatRupiah(order.subtotal)}</dd>
                    {#if order.discount_total > 0}<dt class="text-neutral-600">Diskon{order.voucher_code ? ` (voucher ${order.voucher_code})` : ''}</dt><dd>−{formatRupiah(order.discount_total)}</dd>{/if}
                    <dt class="text-neutral-600">Ongkir</dt><dd>{formatRupiah(order.shipping_cost)}</dd>
                    {#if order.insurance_cost > 0}<dt class="text-neutral-600">Asuransi</dt><dd>{formatRupiah(order.insurance_cost)}</dd>{/if}
                    <dt class="font-semibold">Total</dt><dd class="font-semibold">{formatRupiah(order.grand_total)}</dd>
                </dl>
                {#if order.notes}
                    <p class="rounded-md bg-amber-50 px-3 py-2 text-amber-900"><span class="font-medium">Catatan pembeli:</span> {order.notes}</p>
                {/if}
            </section>

            <section class="grid gap-3 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-riwayat">
                <h2 id="judul-riwayat" class="font-semibold text-neutral-900">Riwayat status</h2>
                <ol class="grid gap-2">
                    {#each order.history as row, index (index)}
                        <li class="grid gap-0.5 border-l-2 border-neutral-200 pl-3">
                            <span class="font-medium text-neutral-900">{row.to_label}</span>
                            <span class="text-neutral-600">{row.created_at ? formatDateTime(row.created_at) : ''} · {row.actor}{row.reason ? ` · ${row.reason}` : ''}</span>
                        </li>
                    {/each}
                </ol>
            </section>
        </div>

        <aside class="grid content-start gap-6">
            <section class="grid gap-1 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-pembeli">
                <h2 id="judul-pembeli" class="mb-1 font-semibold text-neutral-900">Pembeli & alamat</h2>
                {#if order.customer}
                    <p class="text-neutral-900">{order.customer.name}</p>
                    <p class="text-neutral-600">{order.customer.email}</p>
                {:else}
                    <p class="text-neutral-600">Akun pembeli sudah dihapus.</p>
                {/if}
                <p class="mt-2 text-neutral-900">{address.recipient_name} · {address.phone}</p>
                <p class="text-neutral-700">{address.address_line}</p>
                <p class="text-neutral-700">{address.district}, {address.city}, {address.province} {address.postal_code}</p>
            </section>

            <section class="grid gap-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-kirim">
                <h2 id="judul-kirim" class="font-semibold text-neutral-900">Pengiriman</h2>
                {#if order.shipment}
                    <dl class="grid grid-cols-[6rem_1fr] gap-1">
                        <dt class="text-neutral-600">Layanan</dt><dd>{order.shipment.service_name}</dd>
                        <dt class="text-neutral-600">Resi</dt>
                        <dd class="font-mono">{order.shipment.awb_number ?? '—'}</dd>
                        <dt class="text-neutral-600">Status</dt><dd>{order.shipment.status_label}</dd>
                        {#if order.shipment.shipped_at}
                            <dt class="text-neutral-600">Diserahkan</dt><dd>{formatDateTime(order.shipment.shipped_at)}</dd>
                        {/if}
                        {#if order.shipment.delivered_at}
                            <dt class="text-neutral-600">Diterima</dt><dd>{formatDateTime(order.shipment.delivered_at)}</dd>
                        {/if}
                    </dl>
                    {#if order.shipment.tracking.length > 0}
                        <h3 id="judul-lacak" class="font-medium text-neutral-900">Riwayat JNE</h3>
                        <TrackingTimeline tracking={order.shipment.tracking} labelledby="judul-lacak" />
                    {/if}
                    {#if order.shipment.awb_error}
                        <p class="rounded-md bg-red-50 px-3 py-2 text-red-800">
                            Resi otomatis gagal{order.shipment.awb_failed_at ? ` (${formatDateTime(order.shipment.awb_failed_at)})` : ''}: {order.shipment.awb_error}
                        </p>
                    {/if}
                {/if}

                {#if actions.manual_awb}
                    <form onsubmit={saveAwb} class="grid gap-2 border-t border-neutral-200 pt-3">
                        <label for="awb" class="font-medium text-neutral-900">Input resi manual</label>
                        <p class="text-neutral-600">Buat resi di dashboard JNE, lalu masukkan nomornya di sini.</p>
                        <input id="awb" bind:value={awbNumber} autocomplete="off" inputmode="text" maxlength="32"
                            aria-invalid={errors.awb_number ? 'true' : undefined} aria-describedby={errors.awb_number ? 'awb-error' : undefined}
                            class="rounded-md border border-neutral-300 px-3 py-2 font-mono" />
                        {#if errors.awb_number}<p id="awb-error" class="text-red-700">{errors.awb_number}</p>{/if}
                        <button type="submit" disabled={busy} class="justify-self-start rounded-md border border-neutral-300 px-3 py-2 font-medium hover:bg-neutral-100 disabled:opacity-50">
                            Simpan resi
                        </button>
                    </form>
                {/if}
            </section>

            {#if order.complaint}
                <section class="grid gap-2 rounded-lg border p-4 text-sm {complaintOpen ? 'border-amber-300 bg-amber-50' : 'border-neutral-200 bg-white'}" aria-labelledby="judul-komplain">
                    <h2 id="judul-komplain" class="font-semibold text-neutral-900">Komplain pembeli</h2>
                    <p class="text-neutral-900"><span class="font-medium">{order.complaint.category_label}</span> · {formatDateTime(order.complaint.created_at)}</p>
                    <p class="whitespace-pre-line text-neutral-800">{order.complaint.description}</p>
                    {#if order.complaint.resolved_at}
                        <p class="border-t border-neutral-200 pt-2 text-neutral-700">
                            Diselesaikan {order.complaint.resolved_by ? `oleh ${order.complaint.resolved_by} ` : ''}{formatDateTime(order.complaint.resolved_at)}:
                        </p>
                        <p class="whitespace-pre-line text-neutral-900">{order.complaint.resolution_note}</p>
                    {:else if actions.complete}
                        <form onsubmit={complete} class="grid gap-2 border-t border-amber-200 pt-3">
                            <label for="penyelesaian" class="text-neutral-800">Penyelesaian (tampil ke pembeli)</label>
                            <textarea id="penyelesaian" bind:value={resolution} rows="3" maxlength="500"
                                aria-invalid={errors.note ? 'true' : undefined} aria-describedby={errors.note ? 'penyelesaian-error' : undefined}
                                class="rounded-md border border-neutral-300 bg-white px-3 py-2"></textarea>
                            {#if errors.note}<p id="penyelesaian-error" class="text-red-700">{errors.note}</p>{/if}
                            <button type="submit" disabled={busy}
                                class="justify-self-start rounded-md bg-neutral-900 px-3 py-2 font-medium text-white hover:bg-neutral-800 disabled:bg-neutral-400">
                                Komplain selesai, tutup pesanan
                            </button>
                        </form>
                    {/if}
                </section>
            {:else if order.status === 'delivered'}
                <section class="grid gap-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-selesai">
                    <h2 id="judul-selesai" class="font-semibold text-neutral-900">Penyelesaian</h2>
                    {#if order.auto_complete_at}
                        <p class="text-neutral-700">Selesai otomatis pada {formatDateTime(order.auto_complete_at)} bila pembeli tidak komplain.</p>
                    {/if}
                    {#if actions.complete}
                        <button type="button" onclick={() => complete()} disabled={busy}
                            class="justify-self-start rounded-md border border-neutral-300 px-3 py-2 font-medium text-neutral-900 hover:bg-neutral-100 disabled:opacity-50">
                            Tandai selesai sekarang
                        </button>
                    {/if}
                </section>
            {/if}

            {#if actions.cancel}
                <section class="grid gap-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-batal">
                    <h2 id="judul-batal" class="font-semibold text-neutral-900">Batalkan pesanan</h2>
                    <form onsubmit={cancel} class="grid gap-2">
                        <label for="alasan" class="text-neutral-700">Alasan (dicatat di riwayat)</label>
                        <input id="alasan" bind:value={cancelReason} maxlength="255"
                            aria-invalid={errors.reason ? 'true' : undefined} aria-describedby={errors.reason ? 'alasan-error' : undefined}
                            class="rounded-md border border-neutral-300 px-3 py-2" />
                        {#if errors.reason}<p id="alasan-error" class="text-red-700">{errors.reason}</p>{/if}
                        <button type="submit" disabled={busy} class="justify-self-start rounded-md border border-red-300 px-3 py-2 font-medium text-red-700 hover:bg-red-50 disabled:opacity-50">
                            Batalkan pesanan
                        </button>
                    </form>
                </section>
            {/if}
        </aside>
    </div>
</AdminLayout>
