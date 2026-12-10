<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { formatRupiah } from '@/lib/money';
    import TrackingTimeline from '../../../components/TrackingTimeline.svelte';
    import { statusTone, type OrderDetail, type TrackingRow } from '../../../types';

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

    interface Completion {
        auto_complete_at: string | null;
        held_at: string | null;
        hold_reason: string | null;
        held_by: string | null;
    }

    interface Props {
        order: Omit<OrderDetail, 'shipment'> & {
            customer: { name: string; email: string } | null;
            shipment: AdminShipment | null;
            history: HistoryRow[];
            /** Hanya untuk pesanan berstatus Diterima. */
            completion: Completion | null;
        };
        actions: { process: boolean; manual_awb: boolean; ship: boolean; label: boolean; hold: boolean; complete: boolean; cancel: boolean };
        errors?: { order?: string; awb_number?: string; reason?: string };
    }

    let { order, actions, errors = {} }: Props = $props();

    let awbNumber = $state('');
    let cancelReason = $state('');
    let holdReason = $state('');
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

    function ship() {
        if (window.confirm(`Tandai ${order.number} sudah diserahkan ke JNE?`)) {
            post('ship');
        }
    }

    function saveAwb(event: SubmitEvent) {
        event.preventDefault();
        post('awb', { awb_number: awbNumber }, () => (awbNumber = ''));
    }

    function hold(event: SubmitEvent) {
        event.preventDefault();
        post('hold', { reason: holdReason }, () => (holdReason = ''));
    }

    function complete() {
        if (window.confirm(`Tandai ${order.number} selesai? Pembeli menerima email pesanan selesai.`)) {
            post('complete');
        }
    }

    function cancel(event: SubmitEvent) {
        event.preventDefault();
        if (window.confirm(`Batalkan ${order.number}? Stok yang ditahan dilepas dan link bayar dimatikan.`)) {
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
                    {#if order.discount_total > 0}<dt class="text-neutral-600">Diskon</dt><dd>−{formatRupiah(order.discount_total)}</dd>{/if}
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

            {#if order.completion}
                <section class="grid gap-2 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-selesai">
                    <h2 id="judul-selesai" class="font-semibold text-neutral-900">Penyelesaian</h2>
                    {#if order.completion.held_at}
                        <p class="rounded-md bg-amber-50 px-3 py-2 text-amber-900">
                            Ditahan {order.completion.held_by ? `oleh ${order.completion.held_by} ` : ''}pada {formatDateTime(order.completion.held_at)}:
                            {order.completion.hold_reason}
                        </p>
                        <p class="text-neutral-700">Pesanan tidak selesai otomatis. Tandai selesai setelah komplain beres.</p>
                    {:else if order.completion.auto_complete_at}
                        <p class="text-neutral-700">Selesai otomatis pada {formatDateTime(order.completion.auto_complete_at)} bila tidak ada komplain.</p>
                    {/if}
                    {#if actions.hold}
                        <form onsubmit={hold} class="grid gap-2 border-t border-neutral-200 pt-3">
                            <label for="komplain" class="text-neutral-700">Ada komplain? Tulis isinya untuk menahan penyelesaian otomatis.</label>
                            <input id="komplain" bind:value={holdReason} maxlength="255"
                                aria-invalid={errors.reason ? 'true' : undefined} aria-describedby={errors.reason ? 'komplain-error' : undefined}
                                class="rounded-md border border-neutral-300 px-3 py-2" />
                            {#if errors.reason}<p id="komplain-error" class="text-red-700">{errors.reason}</p>{/if}
                            <button type="submit" disabled={busy}
                                class="justify-self-start rounded-md border border-neutral-300 px-3 py-2 font-medium text-neutral-900 hover:bg-neutral-100 disabled:opacity-50">
                                Tahan pesanan
                            </button>
                        </form>
                    {/if}
                    {#if actions.complete}
                        <button type="button" onclick={complete} disabled={busy}
                            class="justify-self-start rounded-md bg-neutral-900 px-3 py-2 font-medium text-white hover:bg-neutral-800 disabled:bg-neutral-400">
                            Tandai selesai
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
