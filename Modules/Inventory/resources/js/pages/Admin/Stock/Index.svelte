<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AdminLayout from '@/components/admin/AdminLayout.svelte';
    import { stockStateLabel, stockStateTone, type StockRow } from '../../../types';

    interface Props {
        filters: { filter: string | null; q: string };
        stocks: { data: StockRow[]; total: number; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
        counts: { all: number; low: number; out: number };
    }

    let { filters, stocks, counts }: Props = $props();

    // svelte-ignore state_referenced_locally
    let search = $state(filters.q);

    const tabs: { filter: string | null; label: string; count: keyof Props['counts'] }[] = [
        { filter: null, label: 'Semua', count: 'all' },
        { filter: 'low', label: 'Menipis', count: 'low' },
        { filter: 'out', label: 'Habis', count: 'out' },
    ];

    function href(filter: string | null, q: string): string {
        const parts = [filter ? `filter=${filter}` : '', q ? `q=${encodeURIComponent(q)}` : ''].filter(Boolean);

        return parts.length > 0 ? `/admin/inventory?${parts.join('&')}` : '/admin/inventory';
    }

    function submitSearch(event: SubmitEvent) {
        event.preventDefault();
        router.get(href(filters.filter, search.trim()), {}, { preserveState: true });
    }
</script>

<AdminLayout title="Stok">
    <nav aria-label="Kondisi stok" class="flex flex-wrap gap-2">
        {#each tabs as tab (tab.label)}
            <Link href={href(tab.filter, filters.q)} aria-current={filters.filter === tab.filter ? 'page' : undefined}
                class="flex items-center gap-1.5 rounded-md border border-neutral-300 px-3 py-1.5 text-sm font-medium hover:bg-neutral-100 aria-[current=page]:border-neutral-900 aria-[current=page]:bg-neutral-900 aria-[current=page]:text-white">
                {tab.label}
                <span class="rounded-full px-1.5 text-xs {tab.filter === 'out' && counts.out > 0 ? 'bg-red-600 text-white' : 'bg-neutral-200 text-neutral-800'}">{counts[tab.count]}</span>
            </Link>
        {/each}
    </nav>

    <form onsubmit={submitSearch} class="flex flex-wrap items-end gap-2" role="search">
        <label class="grid gap-1 text-sm font-medium text-neutral-900">
            Cari SKU atau nama produk
            <input type="search" bind:value={search} maxlength="100" class="w-72 rounded-md border border-neutral-300 px-3 py-2 font-normal" />
        </label>
        <button type="submit" class="rounded-md border border-neutral-300 px-3 py-2 text-sm font-medium hover:bg-neutral-100">Cari</button>
    </form>

    <p class="text-sm text-neutral-600">
        <strong class="font-medium text-neutral-800">Fisik</strong> = barang di gudang.
        <strong class="font-medium text-neutral-800">Ditahan</strong> = dipesan tetapi belum dibayar.
        <strong class="font-medium text-neutral-800">Tersedia</strong> = yang bisa dibeli pembeli.
    </p>

    {#if stocks.data.length === 0}
        <p class="rounded-lg border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-600">Tidak ada varian yang cocok.</p>
    {:else}
        <div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3 font-medium">SKU</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Fisik</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Ditahan</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Tersedia</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kondisi</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    {#each stocks.data as row (row.variant_id)}
                        <tr class="border-b border-neutral-100 last:border-0">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    {#if row.image_url}
                                        <img src={row.image_url} alt="" loading="lazy" class="h-12 w-10 rounded object-cover" />
                                    {:else}
                                        <div class="h-12 w-10 rounded bg-neutral-100"></div>
                                    {/if}
                                    <div>
                                        <div class="font-medium text-neutral-900">{row.product_name}</div>
                                        <div class="text-neutral-600">
                                            {row.label}{#if !row.purchasable}<span class="ml-1.5 rounded bg-neutral-100 px-1.5 py-0.5 text-xs text-neutral-700">tidak dijual</span>{/if}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-neutral-800">{row.sku}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{row.on_hand}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-neutral-600">{row.reserved}</td>
                            <td class="px-4 py-3 text-right font-medium tabular-nums text-neutral-900">{row.available}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full border px-2 py-0.5 text-xs font-medium {stockStateTone[row.state]}">{stockStateLabel[row.state]}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link href={`/admin/inventory/${row.variant_id}`} class="font-medium text-neutral-900 underline underline-offset-2">
                                    Kelola<span class="sr-only"> stok {row.sku}</span>
                                </Link>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <nav aria-label="Halaman" class="flex items-center justify-between text-sm">
            {#if stocks.prev_page_url}<Link href={stocks.prev_page_url} class="font-medium underline underline-offset-2">← Sebelumnya</Link>{:else}<span></span>{/if}
            <span class="text-neutral-600">{stocks.total} varian · halaman {stocks.current_page} dari {stocks.last_page}</span>
            {#if stocks.next_page_url}<Link href={stocks.next_page_url} class="font-medium underline underline-offset-2">Berikutnya →</Link>{:else}<span></span>{/if}
        </nav>
    {/if}
</AdminLayout>
