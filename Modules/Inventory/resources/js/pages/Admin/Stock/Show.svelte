<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatDateTime } from '@/lib/datetime';
    import { signedQty, stockStateLabel, stockStateTone, type StockMovementRow, type StockRow } from '../../../types';

    interface Props {
        stock: StockRow;
        movements: StockMovementRow[];
        errors?: { qty?: string; note?: string; counted?: string; reason?: string };
    }

    let { stock, movements, errors = {} }: Props = $props();

    // bind:value pada input number menghasilkan number, atau null saat kosong.
    let receiveQty = $state<number | null>(null);
    let receiveNote = $state('');
    let counted = $state<number | null>(null);
    let reason = $state('');
    let busy = $state(false);

    const base = $derived(`/admin/inventory/${stock.variant_id}`);
    let difference = $derived(typeof counted === 'number' && Number.isInteger(counted) ? counted - stock.on_hand : null);

    function post(path: string, data: Record<string, string | number | null>, reset: () => void) {
        router.post(`${base}/${path}`, data, {
            preserveScroll: true,
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
            // Ditolak validasi memanggil onError, jadi isian hanya dikosongkan bila tersimpan.
            onSuccess: reset,
        });
    }

    function receive(event: SubmitEvent) {
        event.preventDefault();
        post('receive', { qty: receiveQty, note: receiveNote }, () => {
            receiveQty = null;
            receiveNote = '';
        });
    }

    function adjust(event: SubmitEvent) {
        event.preventDefault();
        post('adjust', { counted, expected_on_hand: stock.on_hand, reason }, () => {
            counted = null;
            reason = '';
        });
    }
</script>

<AdminLayout title={`Stok ${stock.sku}`}>
    <div class="flex flex-wrap items-center gap-3 text-sm">
        <Link href="/admin/inventory" class="text-neutral-600 underline underline-offset-2">← Semua stok</Link>
        <span class="rounded-full border px-3 py-1 font-medium {stockStateTone[stock.state]}">{stockStateLabel[stock.state]}</span>
        {#if !stock.purchasable}<span class="rounded-full bg-neutral-100 px-3 py-1 text-neutral-700">Varian atau produk tidak sedang dijual</span>{/if}
    </div>

    <section aria-label="Ringkasan stok" class="flex flex-wrap items-center gap-6 rounded-lg border border-neutral-200 bg-white p-4">
        {#if stock.image_url}<img src={stock.image_url} alt="" class="h-20 w-16 rounded object-cover" />{/if}
        <div class="grid gap-0.5">
            <p class="font-medium text-neutral-900">{stock.product_name}</p>
            <p class="text-sm text-neutral-600">{stock.label} · <span class="font-mono">{stock.sku}</span></p>
        </div>
        <dl class="ml-auto grid grid-cols-3 gap-6 text-center text-sm">
            <div><dt class="text-neutral-600">Fisik</dt><dd class="text-2xl font-semibold tabular-nums text-neutral-900">{stock.on_hand}</dd></div>
            <div><dt class="text-neutral-600">Ditahan</dt><dd class="text-2xl font-semibold tabular-nums text-neutral-600">{stock.reserved}</dd></div>
            <div><dt class="text-neutral-600">Tersedia</dt><dd class="text-2xl font-semibold tabular-nums text-neutral-900">{stock.available}</dd></div>
        </dl>
    </section>

    <div class="grid gap-6 md:grid-cols-2">
        <section class="grid content-start gap-3 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-masuk">
            <h2 id="judul-masuk" class="font-semibold text-neutral-900">Barang masuk</h2>
            <p class="text-neutral-600">Tambah stok fisik, misalnya kiriman dari konveksi atau supplier.</p>
            <form onsubmit={receive} class="grid gap-3">
                <label class="grid gap-1">
                    <span class="font-medium text-neutral-900">Jumlah masuk</span>
                    <input bind:value={receiveQty} type="number" inputmode="numeric" min="1" max="100000" step="1" required
                        aria-invalid={errors.qty ? 'true' : undefined} aria-describedby={errors.qty ? 'qty-error' : undefined}
                        class="w-40 rounded-md border border-neutral-300 px-3 py-2 tabular-nums" />
                </label>
                {#if errors.qty}<p id="qty-error" class="text-red-700">{errors.qty}</p>{/if}
                <label class="grid gap-1">
                    <span class="font-medium text-neutral-900">Catatan <span class="font-normal text-neutral-600">(opsional)</span></span>
                    <input bind:value={receiveNote} maxlength="255" placeholder="mis. Kiriman konveksi 12 Des" class="rounded-md border border-neutral-300 px-3 py-2" />
                </label>
                <button type="submit" disabled={busy} class="justify-self-start rounded-md bg-neutral-900 px-4 py-2 font-medium text-white hover:bg-neutral-800 disabled:bg-neutral-400">
                    Tambah stok
                </button>
            </form>
        </section>

        <section class="grid content-start gap-3 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-opname">
            <h2 id="judul-opname" class="font-semibold text-neutral-900">Stock opname</h2>
            <p class="text-neutral-600">Isi jumlah hasil hitung di gudang. Selisihnya dicatat beserta alasan.</p>
            <form onsubmit={adjust} class="grid gap-3">
                <label class="grid gap-1">
                    <span class="font-medium text-neutral-900">Jumlah fisik hasil hitung</span>
                    <input bind:value={counted} type="number" inputmode="numeric" min={stock.reserved} max="100000" step="1" required
                        aria-invalid={errors.counted ? 'true' : undefined} aria-describedby="counted-help{errors.counted ? ' counted-error' : ''}"
                        class="w-40 rounded-md border border-neutral-300 px-3 py-2 tabular-nums" />
                </label>
                <p id="counted-help" class="text-neutral-600" aria-live="polite">
                    {#if difference === null}
                        Sekarang tercatat {stock.on_hand}.
                    {:else if difference === 0}
                        Sama dengan yang tercatat.
                    {:else}
                        Selisih <strong class="font-semibold {difference < 0 ? 'text-red-700' : 'text-emerald-700'}">{difference > 0 ? `+${difference}` : `−${Math.abs(difference)}`}</strong> dari {stock.on_hand}.
                    {/if}
                </p>
                {#if errors.counted}<p id="counted-error" role="alert" class="text-red-700">{errors.counted}</p>{/if}
                <label class="grid gap-1">
                    <span class="font-medium text-neutral-900">Alasan</span>
                    <input bind:value={reason} maxlength="255" required placeholder="mis. Opname akhir bulan, 2 cacat jahit"
                        aria-invalid={errors.reason ? 'true' : undefined} aria-describedby={errors.reason ? 'reason-error' : undefined}
                        class="rounded-md border border-neutral-300 px-3 py-2" />
                </label>
                {#if errors.reason}<p id="reason-error" class="text-red-700">{errors.reason}</p>{/if}
                <button type="submit" disabled={busy || difference === 0} class="justify-self-start rounded-md border border-neutral-300 px-4 py-2 font-medium hover:bg-neutral-100 disabled:opacity-50">
                    Simpan hasil hitung
                </button>
            </form>
        </section>
    </div>

    <section class="grid gap-3 rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-riwayat">
        <h2 id="judul-riwayat" class="font-semibold text-neutral-900">Riwayat mutasi</h2>
        {#if movements.length === 0}
            <p class="text-neutral-600">Belum ada mutasi.</p>
        {:else}
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="text-neutral-600">
                        <tr>
                            <th scope="col" class="py-1.5 pr-4 font-medium">Waktu</th>
                            <th scope="col" class="py-1.5 pr-4 font-medium">Jenis</th>
                            <th scope="col" class="py-1.5 pr-4 text-right font-medium">Jumlah</th>
                            <th scope="col" class="py-1.5 pr-4 font-medium">Catatan</th>
                            <th scope="col" class="py-1.5 font-medium">Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each movements as movement, index (index)}
                            <tr class="border-t border-neutral-100">
                                <td class="py-2 pr-4 whitespace-nowrap text-neutral-700">{formatDateTime(movement.created_at)}</td>
                                <td class="py-2 pr-4">{movement.type_label}</td>
                                <td class="py-2 pr-4 text-right font-medium tabular-nums">{signedQty(movement)}</td>
                                <td class="py-2 pr-4 text-neutral-700">{movement.note ?? '—'}</td>
                                <td class="py-2 text-neutral-700">{movement.actor ?? 'Sistem'}</td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        {/if}
    </section>
</AdminLayout>
