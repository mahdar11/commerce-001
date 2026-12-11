<script lang="ts">
    import { formatRupiah } from '@/lib/money';
    import { axisTicks, compactRupiah, shortDate } from '../lib/chart';
    import type { SalesPoint } from '../types';

    interface Props {
        series: SalesPoint[];
        bucket: 'day' | 'month';
    }

    let { series, bucket }: Props = $props();

    const MAX_LABELS = 7;

    let max = $derived(Math.max(0, ...series.map((point) => point.net)));
    let ticks = $derived(axisTicks(max));
    let top = $derived(ticks[ticks.length - 1] || 1);
    let labelEvery = $derived(Math.ceil(series.length / MAX_LABELS));

    let active = $state<number | null>(null);
    // Satu titik Tab untuk seluruh grafik; panah kiri/kanan berpindah batang.
    let cursor = $state<number | null>(null);
    let tabStop = $derived(Math.min(cursor ?? series.length - 1, series.length - 1));
    let bars = $state<HTMLButtonElement[]>([]);
    let tip = $derived(active === null ? null : (series[active] ?? null));

    const percent = (value: number) => (value / top) * 100;

    function move(event: KeyboardEvent, index: number) {
        const target = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: series.length - 1 }[event.key];
        if (target === undefined || target < 0 || target >= series.length) {
            return;
        }
        event.preventDefault();
        cursor = target;
        bars[target]?.focus();
    }
</script>

{#if max === 0}
    <p class="rounded-md border border-dashed border-neutral-300 p-8 text-center text-sm text-neutral-600">Belum ada penjualan pada periode ini.</p>
{:else}
    <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 text-xs text-neutral-600">
        <div class="relative h-56 w-14" aria-hidden="true">
            {#each ticks as tick (tick)}
                <span class="absolute right-0 translate-y-1/2 whitespace-nowrap tabular-nums" style:bottom={`${percent(tick)}%`}>{compactRupiah(tick)}</span>
            {/each}
        </div>

        <div class="relative h-56" role="group" aria-label="Grafik penjualan. Panah kiri dan kanan untuk berpindah batang.">
            {#each ticks as tick (tick)}
                <span class="absolute inset-x-0 border-t {tick === 0 ? 'border-neutral-400' : 'border-neutral-200'}" style:bottom={`${percent(tick)}%`} aria-hidden="true"></span>
            {/each}

            <div class="absolute inset-0 flex">
                {#each series as point, index (point.date)}
                    <button type="button" bind:this={bars[index]} tabindex={index === tabStop ? 0 : -1}
                        aria-label={`${shortDate(point.date, bucket)}: ${formatRupiah(point.net)}, ${point.orders} pesanan`}
                        onpointerenter={() => (active = index)} onpointerleave={() => (active = null)}
                        onfocus={() => ((active = index), (cursor = index))} onblur={() => (active = null)} onkeydown={(event) => move(event, index)}
                        class="flex h-full min-w-0 flex-1 cursor-default items-end justify-center px-px focus-visible:outline-2 focus-visible:outline-neutral-900">
                        <span data-bar class="w-full max-w-6 rounded-t {active === index ? 'bg-[#1a5fae]' : 'bg-[#257de0]'}" style:height={`${percent(point.net)}%`}></span>
                    </button>
                {/each}
            </div>

            {#if tip && active !== null}
                {@const at = ((active + 0.5) / series.length) * 100}
                <div data-testid="chart-tooltip" style:left={`${at}%`} style:bottom={`min(calc(${percent(tip.net)}% + 0.5rem), calc(100% - 2.5rem))`}
                    class="pointer-events-none absolute z-10 rounded-md border border-neutral-200 bg-white px-3 py-2 whitespace-nowrap shadow-md {at < 15 ? '' : at > 85 ? '-translate-x-full' : '-translate-x-1/2'}">
                    <p class="text-sm font-semibold text-neutral-900">{formatRupiah(tip.net)}</p>
                    <p class="text-neutral-600">{shortDate(tip.date, bucket)} · {tip.orders} pesanan</p>
                </div>
            {/if}
        </div>

        <div class="col-start-2 mt-2 flex" aria-hidden="true">
            {#each series as point, index (point.date)}
                <span class="relative h-4 min-w-0 flex-1">
                    {#if (series.length - 1 - index) % labelEvery === 0}
                        <!-- Di ponsel hanya separuh label yang muat. -->
                        <span class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap {(series.length - 1 - index) % (labelEvery * 2) === 0 ? '' : 'max-sm:hidden'}">{shortDate(point.date, bucket)}</span>
                    {/if}
                </span>
            {/each}
        </div>
    </div>

    <details class="mt-4 text-sm">
        <summary class="w-fit cursor-pointer font-medium text-neutral-900 underline underline-offset-2">Lihat sebagai tabel</summary>
        <div class="mt-3 max-h-80 overflow-auto rounded-md border border-neutral-200">
            <table class="w-full text-left">
                <thead class="sticky top-0 bg-neutral-50 text-neutral-600">
                    <tr>
                        <th scope="col" class="px-3 py-2 font-medium">{bucket === 'month' ? 'Bulan' : 'Tanggal'}</th>
                        <th scope="col" class="px-3 py-2 text-right font-medium">Pesanan</th>
                        <th scope="col" class="px-3 py-2 text-right font-medium">Penjualan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 tabular-nums">
                    {#each series as point (point.date)}
                        <tr>
                            <td class="px-3 py-1.5">{shortDate(point.date, bucket)}</td>
                            <td class="px-3 py-1.5 text-right">{point.orders}</td>
                            <td class="px-3 py-1.5 text-right">{formatRupiah(point.net)}</td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </details>
{/if}
