<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatRupiah } from '@/lib/money';
    import SalesChart from '../../components/SalesChart.svelte';
    import { presets } from '../../lib/period';
    import type { SalesReportProps } from '../../types';

    let { period, totals, bucket, series, top_products, can_export }: SalesReportProps = $props();

    const quick = presets();

    // svelte-ignore state_referenced_locally
    let from = $state(period.from);
    // svelte-ignore state_referenced_locally
    let to = $state(period.to);
    $effect(() => {
        from = period.from;
        to = period.to;
    });

    let errors = $derived(($page.props as { errors?: Record<string, string> }).errors ?? {});
    let error = $derived(errors.from ?? errors.to ?? null);
    let average = $derived(totals.orders === 0 ? 0 : Math.round(totals.net / totals.orders));
    let tiles = $derived([
        { label: 'Penjualan', value: formatRupiah(totals.net), note: 'Harga barang setelah diskon' },
        { label: 'Pesanan dibayar', value: String(totals.orders), note: null },
        { label: 'Barang terjual', value: String(totals.units), note: null },
        { label: 'Rata-rata per pesanan', value: totals.orders === 0 ? '—' : formatRupiah(average), note: null },
    ]);

    const query = (range: { from: string; to: string }) => `?from=${range.from}&to=${range.to}`;

    function apply(event: SubmitEvent) {
        event.preventDefault();
        router.get('/admin/reports/sales', { from, to }, { preserveState: true, preserveScroll: true });
    }
</script>

<AdminLayout title="Laporan penjualan">
    {#snippet actions()}
        {#if can_export}
            <a href={`/admin/reports/sales/export${query(period)}`} download
                class="rounded-md border border-neutral-300 bg-white px-4 py-2 text-sm font-medium text-neutral-900 hover:bg-neutral-100">Unduh CSV</a>
        {/if}
    {/snippet}

    <div class="grid gap-2">
        <div class="flex flex-wrap items-end gap-x-6 gap-y-3">
            <nav aria-label="Periode" class="flex flex-wrap gap-2">
                {#each quick as preset (preset.label)}
                    <Link href={`/admin/reports/sales${query(preset)}`} preserveScroll
                        aria-current={preset.from === period.from && preset.to === period.to ? 'page' : undefined}
                        class="rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm font-medium hover:bg-neutral-100 aria-[current=page]:border-neutral-900 aria-[current=page]:bg-neutral-900 aria-[current=page]:text-white">
                        {preset.label}
                    </Link>
                {/each}
            </nav>
            <form onsubmit={apply} class="flex flex-wrap items-end gap-2 text-sm">
                <label class="grid gap-1 font-medium text-neutral-900">Dari
                    <input type="date" bind:value={from} required aria-invalid={error ? 'true' : undefined} aria-describedby={error ? 'periode-error' : undefined}
                        class="rounded-md border border-neutral-300 bg-white px-3 py-1.5 font-normal aria-[invalid=true]:border-red-600" />
                </label>
                <label class="grid gap-1 font-medium text-neutral-900">Sampai
                    <input type="date" bind:value={to} required aria-invalid={error ? 'true' : undefined} aria-describedby={error ? 'periode-error' : undefined}
                        class="rounded-md border border-neutral-300 bg-white px-3 py-1.5 font-normal aria-[invalid=true]:border-red-600" />
                </label>
                <button type="submit" class="rounded-md border border-neutral-300 bg-white px-3 py-2 font-medium hover:bg-neutral-100">Terapkan</button>
            </form>
        </div>
        {#if error}<p id="periode-error" role="alert" class="text-sm text-red-700">{error}</p>{/if}
    </div>

    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {#each tiles as tile (tile.label)}
            <div class="grid content-start gap-1 rounded-lg border border-neutral-200 bg-white p-4">
                <dt class="text-sm text-neutral-600">{tile.label}</dt>
                <dd class="text-2xl font-semibold text-neutral-900">{tile.value}</dd>
                {#if tile.note}<dd class="text-xs text-neutral-600">{tile.note}</dd>{/if}
            </div>
        {/each}
    </dl>

    <section class="rounded-lg border border-neutral-200 bg-white p-4" aria-labelledby="judul-grafik">
        <h2 id="judul-grafik" class="mb-4 font-semibold text-neutral-900">Penjualan per {bucket === 'month' ? 'bulan' : 'hari'} (Rp)</h2>
        <SalesChart {series} {bucket} />
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="min-w-0 rounded-lg border border-neutral-200 bg-white p-4" aria-labelledby="judul-terlaris">
            <h2 id="judul-terlaris" class="mb-3 font-semibold text-neutral-900">Produk terlaris</h2>
            {#if top_products.length === 0}
                <p class="text-sm text-neutral-600">Belum ada barang terjual.</p>
            {:else}
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 text-neutral-600">
                            <tr>
                                <th scope="col" class="py-2 font-medium">Produk</th>
                                <th scope="col" class="py-2 pl-4 text-right font-medium">Terjual</th>
                                <th scope="col" class="py-2 pl-4 text-right font-medium">Nilai sebelum diskon</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            {#each top_products as product (product.product_id)}
                                <tr>
                                    <td class="py-2 text-neutral-900">{product.name}</td>
                                    <td class="py-2 pl-4 text-right tabular-nums">{product.units}</td>
                                    <td class="py-2 pl-4 text-right whitespace-nowrap tabular-nums">{formatRupiah(product.revenue)}</td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            {/if}
        </section>

        <section class="rounded-lg border border-neutral-200 bg-white p-4 text-sm" aria-labelledby="judul-rincian">
            <h2 id="judul-rincian" class="mb-3 text-base font-semibold text-neutral-900">Uang yang diterima</h2>
            <dl class="grid grid-cols-[1fr_auto] gap-2 [&_dd]:text-right [&_dd]:tabular-nums">
                <dt class="text-neutral-600">Harga barang</dt><dd>{formatRupiah(totals.goods)}</dd>
                <dt class="text-neutral-600">Diskon voucher</dt><dd>{totals.discount > 0 ? '−' : ''}{formatRupiah(totals.discount)}</dd>
                <dt class="text-neutral-600">Ongkir dibayar pembeli</dt><dd>{formatRupiah(totals.shipping)}</dd>
                <dt class="border-t border-neutral-200 pt-2 font-semibold">Total</dt><dd class="border-t border-neutral-200 pt-2 font-semibold">{formatRupiah(totals.received)}</dd>
            </dl>
            <p class="mt-3 text-xs text-neutral-600">Dihitung dari pesanan yang dibayar pada periode ini dan tidak dibatalkan. Belum dipotong biaya Xendit.</p>
        </section>
    </div>
</AdminLayout>
