<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import BackLink from '@/components/store/BackLink.svelte';
    import StoreLayout from '@/components/store/StoreLayout.svelte';
    import { apiRequest, firstError, type ApiError } from '@/lib/api';
    import { formatDateTime } from '@/lib/datetime';
    import { confirmDialog } from '@/lib/dialog';
    import { formatRupiah } from '@/lib/money';
    import PaymentCountdown from '../../components/PaymentCountdown.svelte';
    import TrackingTimeline from '../../components/TrackingTimeline.svelte';
    import { statusTone, type ComplaintCategoryOption, type OrderDetail } from '../../types';

    interface Props {
        order: OrderDetail;
        complaint_categories?: ComplaintCategoryOption[];
    }

    let { order, complaint_categories = [] }: Props = $props();

    let complaintOpen = $state(false);
    let complaintCategory = $state('');
    let complaintText = $state('');
    let complaintErrors = $state<{ category?: string; description?: string }>({});

    let busy = $state<'pay' | 'cancel' | 'refresh' | 'complaint' | null>(null);
    let error = $state<string | null>(null);

    let address = $derived(order.shipping_address);

    async function pay() {
        busy = 'pay';
        error = null;
        const result = await apiRequest<{ data: { payment_url: string } }>('POST', `/api/v1/orders/${order.ulid}/payment`);
        if (result.ok) {
            window.location.assign(result.data.data.payment_url);
            return;
        }
        busy = null;
        error = firstError(result.data);
        if (result.status === 409) {
            router.reload({ only: ['order'] });
        }
    }

    async function cancel() {
        // "Kembali", bukan "Batal": jangan sampai tertukar dengan "Batalkan pesanan".
        if (!(await confirmDialog({
            title: `Batalkan pesanan ${order.number}?`, text: 'Stok yang ditahan akan dilepas.',
            confirmText: 'Batalkan pesanan', cancelText: 'Kembali', danger: true,
        }))) {
            return;
        }
        busy = 'cancel';
        error = null;
        const result = await apiRequest('POST', `/api/v1/orders/${order.ulid}/cancel`);
        busy = null;
        if (!result.ok) {
            error = firstError(result.data);
        }
        router.reload({ only: ['order'] });
    }

    async function submitComplaint(event: SubmitEvent) {
        event.preventDefault();
        busy = 'complaint';
        error = null;
        complaintErrors = {};
        const result = await apiRequest<ApiError>('POST', `/api/v1/orders/${order.ulid}/complaint`, {
            category: complaintCategory,
            description: complaintText,
        });
        busy = null;
        if (result.ok) {
            complaintOpen = false;
            router.reload({ only: ['order'] });
            return;
        }
        if (result.status === 422) {
            complaintErrors = {
                category: result.data.errors?.category?.[0],
                description: result.data.errors?.description?.[0],
            };
            return;
        }
        error = firstError(result.data);
        router.reload({ only: ['order'] });
    }

    // Status hanya berubah lewat callback Xendit di server; tombol ini sekadar memuat ulang data.
    function refresh() {
        busy = 'refresh';
        router.reload({ only: ['order'], onFinish: () => (busy = null) });
    }
</script>

<svelte:head>
    <title>Pesanan {order.number}</title>
</svelte:head>

<StoreLayout>
    <main class="mx-auto grid max-w-3xl gap-6">
        <header class="grid gap-2">
            <BackLink href="/account/orders" label="Pesanan saya" />
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-headline-mobile text-on-surface sm:text-headline">{order.number}</h1>
                <span class="rounded-full border px-3 py-1 text-sm font-medium {statusTone(order.status)}">{order.status_label}</span>
            </div>
            <p class="text-sm text-on-surface-variant">Dibuat {formatDateTime(order.created_at)}</p>
        </header>

        <section class="grid gap-3 store-card text-sm" aria-live="polite">
            {#if order.status === 'pending_payment' && order.can_pay}
                <PaymentCountdown expiresAt={order.payment_expires_at} onexpire={() => router.reload({ only: ['order'] })} />
                <p class="text-on-surface">
                    Bayar <strong>{formatRupiah(order.grand_total)}</strong> sebelum <strong>{formatDateTime(order.payment_expires_at)}</strong>.
                    Setelah lewat, pesanan dibatalkan otomatis.
                </p>
                <p class="text-on-surface-variant">Sudah bayar? Status berubah setelah Xendit mengonfirmasi, biasanya dalam beberapa detik.</p>
                <div class="flex flex-wrap gap-3">
                    <button type="button" onclick={pay} disabled={busy !== null} class="btn-primary">
                        {busy === 'pay' ? 'Membuka pembayaran…' : 'Bayar sekarang'}
                    </button>
                    <button type="button" onclick={refresh} disabled={busy !== null} class="btn-secondary">
                        Cek status pembayaran
                    </button>
                </div>
            {:else if order.status === 'pending_payment'}
                <p class="text-on-surface">Batas waktu pembayaran sudah lewat. Pesanan akan dibatalkan otomatis.</p>
            {:else if order.status === 'completed'}
                <p class="text-on-surface">Pesanan selesai. Terima kasih sudah berbelanja.</p>
            {:else if order.status === 'delivered'}
                <p class="text-on-surface">Paket sudah diterima{order.shipment?.delivered_at ? ` ${formatDateTime(order.shipment.delivered_at)}` : ''}.</p>
            {:else if order.paid_at}
                <p class="text-on-surface">Pembayaran diterima {formatDateTime(order.paid_at)}. Pesanan sedang kami siapkan.</p>
            {:else if order.cancelled_at}
                <p class="text-on-surface">
                    {order.status === 'expired' ? 'Pesanan kedaluwarsa' : 'Pesanan dibatalkan'} {formatDateTime(order.cancelled_at)}{order.cancel_reason ? ` (${order.cancel_reason})` : ''}.
                </p>
            {/if}

            {#if order.can_cancel}
                <button type="button" onclick={cancel} disabled={busy !== null}
                    class="justify-self-start font-medium text-red-700 underline underline-offset-2 disabled:opacity-50">
                    Batalkan pesanan
                </button>
            {/if}

            {#if error}
                <p role="alert" class="animate-enter rounded-control bg-red-50 px-4 py-3 text-red-800">{error}</p>
            {/if}
        </section>

        {#if order.complaint}
            <section class="grid gap-2 rounded-card border border-amber-200 bg-amber-50 p-4 text-sm" aria-labelledby="judul-komplain">
                <h2 id="judul-komplain" class="font-semibold text-on-surface">Komplain Anda</h2>
                <p class="text-on-surface"><span class="font-medium">{order.complaint.category_label}</span> · dikirim {formatDateTime(order.complaint.created_at)}</p>
                <p class="whitespace-pre-line text-on-surface">{order.complaint.description}</p>
                {#if order.complaint.resolved_at}
                    <div class="mt-1 rounded-control bg-surface-lowest px-3 py-2">
                        <p class="font-medium text-on-surface">Diselesaikan {formatDateTime(order.complaint.resolved_at)}</p>
                        <p class="whitespace-pre-line text-on-surface">{order.complaint.resolution_note}</p>
                    </div>
                {:else}
                    <p class="text-on-surface-variant">Tim kami akan menghubungi Anda lewat email atau telepon. Pesanan tidak selesai otomatis selama komplain diproses.</p>
                {/if}
            </section>
        {:else if order.can_complain_until}
            <section class="grid gap-3 store-card text-sm" aria-labelledby="judul-komplain">
                <h2 id="judul-komplain" class="font-semibold text-on-surface">Ada masalah dengan pesanan?</h2>
                <p class="text-on-surface-variant">
                    Ajukan komplain sampai <strong>{formatDateTime(order.can_complain_until)}</strong>. Setelah itu pesanan otomatis selesai.
                </p>
                {#if !complaintOpen}
                    <button type="button" onclick={() => (complaintOpen = true)}
                        class="justify-self-start btn-secondary">
                        Ajukan komplain
                    </button>
                {:else}
                    <form onsubmit={submitComplaint} class="grid animate-enter gap-3" novalidate>
                        <fieldset class="grid gap-2" aria-describedby={complaintErrors.category ? 'komplain-jenis-error' : undefined}>
                            <legend class="mb-1 font-medium text-on-surface">Jenis masalah</legend>
                            {#each complaint_categories as option (option.value)}
                                <label class="flex items-center gap-2 text-on-surface">
                                    <input type="radio" name="category" value={option.value} bind:group={complaintCategory} class="size-4" />
                                    {option.label}
                                </label>
                            {/each}
                            {#if complaintErrors.category}<p id="komplain-jenis-error" class="text-red-700">{complaintErrors.category}</p>{/if}
                        </fieldset>
                        <label class="grid gap-1 font-medium text-on-surface">
                            Ceritakan masalahnya
                            <textarea bind:value={complaintText} rows="4" maxlength="1000"
                                aria-invalid={complaintErrors.description ? 'true' : undefined}
                                aria-describedby={complaintErrors.description ? 'komplain-cerita-error' : 'komplain-cerita-bantuan'}
                                class="rounded-control border border-outline-variant px-3 py-2 font-normal"></textarea>
                        </label>
                        {#if complaintErrors.description}
                            <p id="komplain-cerita-error" class="text-red-700">{complaintErrors.description}</p>
                        {:else}
                            <p id="komplain-cerita-bantuan" class="text-on-surface-variant">Misalnya ukuran yang datang, kerusakan yang terlihat, atau barang yang kurang.</p>
                        {/if}
                        <div class="flex flex-wrap gap-3">
                            <button type="submit" disabled={busy !== null} class="btn-primary">
                                {busy === 'complaint' ? 'Mengirim…' : 'Kirim komplain'}
                            </button>
                            <button type="button" onclick={() => (complaintOpen = false)} disabled={busy !== null} class="btn-secondary">
                                Batal
                            </button>
                        </div>
                    </form>
                {/if}
            </section>
        {/if}

        <section class="grid gap-3 store-card text-sm" aria-labelledby="judul-barang">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="judul-barang" class="font-semibold text-on-surface">Barang</h2>
                {#if order.invoice_url}
                    <!-- Unduhan file biasa, bukan kunjungan Inertia. -->
                    <a href={order.invoice_url} download class="font-medium text-on-surface underline underline-offset-2 hover:text-primary-container">Unduh invoice (PDF)</a>
                {/if}
            </div>
            <ul class="grid gap-3">
                {#each order.items as item (item.variant_id)}
                    <li class="flex justify-between gap-3">
                        <span class="grid gap-0.5">
                            <span class="text-on-surface">{item.product_name}</span>
                            <span class="text-on-surface-variant">{item.variant_label} · {item.qty} × {formatRupiah(item.unit_price)}</span>
                        </span>
                        <span class="text-on-surface">{formatRupiah(item.line_total)}</span>
                    </li>
                {/each}
            </ul>
            <dl class="grid grid-cols-[1fr_auto] gap-2 [&_dd]:text-right border-t border-surface-container pt-3">
                <dt class="text-on-surface-variant">Subtotal</dt>
                <dd class="text-on-surface">{formatRupiah(order.subtotal)}</dd>
                {#if order.discount_total > 0}
                    <dt class="text-on-surface-variant">Diskon{order.voucher_code ? ` (voucher ${order.voucher_code})` : ''}</dt>
                    <dd class="text-on-surface">−{formatRupiah(order.discount_total)}</dd>
                {/if}
                <dt class="text-on-surface-variant">Ongkir</dt>
                <dd class="text-on-surface">{formatRupiah(order.shipping_cost)}</dd>
                {#if order.insurance_cost > 0}
                    <dt class="text-on-surface-variant">Asuransi</dt>
                    <dd class="text-on-surface">{formatRupiah(order.insurance_cost)}</dd>
                {/if}
                <dt class="font-semibold text-on-surface">Total</dt>
                <dd class="font-semibold text-on-surface">{formatRupiah(order.grand_total)}</dd>
            </dl>
        </section>

        <section class="grid gap-1 store-card text-sm" aria-labelledby="judul-kirim">
            <h2 id="judul-kirim" class="mb-1 font-semibold text-on-surface">Pengiriman</h2>
            {#if order.shipment}
                <dl class="mb-2 grid grid-cols-[8rem_1fr] gap-1">
                    <dt class="text-on-surface-variant">Layanan</dt>
                    <dd class="text-on-surface">{order.shipment.service_name}</dd>
                    {#if order.shipment.awb_number}
                        <dt class="text-on-surface-variant">No. resi</dt>
                        <dd class="font-medium text-on-surface select-all">{order.shipment.awb_number}</dd>
                        <dt class="text-on-surface-variant">Status</dt>
                        <dd class="text-on-surface">{order.shipment.status_label}</dd>
                        {#if order.shipment.delivered_at}
                            <dt class="text-on-surface-variant">Diterima</dt>
                            <dd class="text-on-surface">{formatDateTime(order.shipment.delivered_at)}</dd>
                        {/if}
                    {:else if order.paid_at}
                        <dt class="text-on-surface-variant">No. resi</dt>
                        <dd class="text-on-surface-variant">Sedang dibuat</dd>
                    {/if}
                </dl>
                {#if order.shipment.tracking.length > 0}
                    <h3 id="judul-lacak" class="mt-1 font-medium text-on-surface">Lacak paket</h3>
                    <div class="mb-3"><TrackingTimeline tracking={order.shipment.tracking} labelledby="judul-lacak" /></div>
                {:else if order.shipment.awb_number && order.status === 'shipped'}
                    <p class="mb-2 text-on-surface-variant">Riwayat perjalanan muncul setelah paket dipindai JNE, biasanya dalam 1×24 jam.</p>
                {/if}
            {/if}
            <p class="text-on-surface">{address.recipient_name} · {address.phone}</p>
            <p class="text-on-surface-variant">{address.address_line}</p>
            <p class="text-on-surface-variant">{address.district}, {address.city}, {address.province} {address.postal_code}</p>
            {#if order.notes}
                <p class="mt-2 text-on-surface-variant"><span class="font-medium text-on-surface">Catatan:</span> {order.notes}</p>
            {/if}
        </section>
    </main>
</StoreLayout>
