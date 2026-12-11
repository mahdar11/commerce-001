<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { formatRupiah } from '@/lib/money';
    import type { AdminSharedProps } from '@/types/admin';
    import type { DashboardProps } from '../types';

    let { sales, orders, stock }: DashboardProps = $props();

    let name = $derived(($page.props as unknown as AdminSharedProps).auth?.admin?.name ?? '');
    let nothing = $derived(sales === null && orders === null && stock === null);
    // Mendesak ditandai merah hanya bila ada isinya.
    let work = $derived(
        orders === null
            ? []
            : [
                  { label: 'Perlu diproses', count: orders.to_process, status: 'paid', urgent: false },
                  { label: 'Resi gagal', count: orders.awb_failed, status: 'awb_failed', urgent: true },
                  { label: 'Komplain', count: orders.complaints, status: 'complaint', urgent: true },
                  { label: 'Gagal kirim', count: orders.delivery_failed, status: 'delivery_failed', urgent: true },
              ],
    );
</script>

<AdminLayout title="Dasbor">
    {#if nothing}
        <p class="rounded-lg border border-neutral-200 bg-white p-6 text-sm text-neutral-700">Halo, {name}. Pilih pekerjaan Anda di menu atas.</p>
    {/if}

    {#if sales}
        <section class="flex flex-wrap items-end justify-between gap-4 rounded-lg border border-neutral-200 bg-white p-6" aria-labelledby="judul-penjualan">
            <div class="grid gap-1">
                <h2 id="judul-penjualan" class="text-sm text-neutral-600">Penjualan hari ini</h2>
                <p class="text-5xl font-semibold tracking-tight text-neutral-900">{formatRupiah(sales.today.net)}</p>
                <p class="text-sm text-neutral-700">
                    {sales.today.orders} pesanan dibayar · kemarin {formatRupiah(sales.yesterday.net)} dari {sales.yesterday.orders} pesanan
                </p>
            </div>
            <Link href="/admin/reports/sales" class="text-sm font-medium text-neutral-900 underline underline-offset-2">Lihat laporan</Link>
        </section>
    {/if}

    {#if orders}
        <section class="grid gap-3" aria-labelledby="judul-pesanan">
            <h2 id="judul-pesanan" class="font-semibold text-neutral-900">Pesanan yang menunggu</h2>
            <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {#each work as item (item.status)}
                    <li>
                        <Link href={`/admin/orders?status=${item.status}`}
                            class="grid gap-1 rounded-lg border bg-white p-4 hover:bg-neutral-50 {item.urgent && item.count > 0 ? 'border-red-300' : 'border-neutral-200'}">
                            <span class="text-sm text-neutral-600">{item.label}</span>
                            <span class="text-2xl font-semibold {item.urgent && item.count > 0 ? 'text-red-700' : 'text-neutral-900'}">{item.count}</span>
                        </Link>
                    </li>
                {/each}
            </ul>
        </section>
    {/if}

    {#if stock}
        <section class="grid gap-3" aria-labelledby="judul-stok">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="judul-stok" class="font-semibold text-neutral-900">Stok menipis</h2>
                <p class="flex gap-4 text-sm">
                    <Link href="/admin/inventory?filter=low" class="font-medium underline underline-offset-2">{stock.low} menipis</Link>
                    <Link href="/admin/inventory?filter=out" class="font-medium underline underline-offset-2">{stock.out} habis</Link>
                </p>
            </div>
            {#if stock.items.length === 0}
                <p class="rounded-lg border border-neutral-200 bg-white p-4 text-sm text-neutral-600">Semua stok aman.</p>
            {:else}
                <ul class="divide-y divide-neutral-100 rounded-lg border border-neutral-200 bg-white text-sm">
                    {#each stock.items as item (item.variant_id)}
                        <li>
                            <Link href={`/admin/inventory/${item.variant_id}`} class="flex items-center justify-between gap-4 px-4 py-3 hover:bg-neutral-50">
                                <span class="min-w-0">
                                    <span class="font-medium text-neutral-900">{item.product_name}</span>
                                    <span class="block text-neutral-600">{[item.label, item.sku].filter(Boolean).join(' · ')}</span>
                                </span>
                                <span class="whitespace-nowrap {item.available === 0 ? 'font-medium text-red-700' : 'text-neutral-700'}">{item.available === 0 ? 'Habis' : `Sisa ${item.available}`}</span>
                            </Link>
                        </li>
                    {/each}
                </ul>
            {/if}
        </section>
    {/if}
</AdminLayout>
