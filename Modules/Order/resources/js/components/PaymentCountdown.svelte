<script lang="ts">
    import Clock from '@lucide/svelte/icons/clock';
    import { countdown } from '../lib/countdown';

    interface Props {
        /** Batas bayar dari server (ISO 8601). */
        expiresAt: string;
        /** Dipanggil sekali saat waktu habis; halaman memuat ulang status dari server. */
        onexpire: () => void;
    }

    let { expiresAt, onexpire }: Props = $props();

    let now = $state(Date.now());
    let left = $derived(countdown(expiresAt, now));
    // Jam hanya tampil bila sejak awal sisa waktunya satu jam atau lebih, agar lebar angka tidak berubah di tengah jalan.
    // svelte-ignore state_referenced_locally
    const showHours = countdown(expiresAt, now).hours > 0;
    // Sepuluh menit terakhir diberi warna peringatan; tanpa kedip atau animasi.
    let urgent = $derived(!left.expired && left.hours === 0 && left.minutes < 10);

    let segments = $derived([
        ...(showHours ? [{ value: left.hours, unit: 'jam' }] : []),
        { value: left.minutes, unit: 'menit' },
        { value: left.seconds, unit: 'detik' },
    ]);

    // Dihitung ulang dari jam sistem setiap detik, jadi tidak melenceng walau tab sempat tertidur.
    $effect(() => {
        let fired = false;
        const timer = setInterval(() => {
            now = Date.now();
            if (!fired && countdown(expiresAt, now).expired) {
                fired = true;
                clearInterval(timer);
                onexpire();
            }
        }, 1000);

        return () => clearInterval(timer);
    });

    const pad = (value: number) => String(value).padStart(2, '0');
</script>

<div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 rounded-card bg-linear-to-r px-4 py-3 ring-1 transition-colors duration-150 ease-snappy
    {urgent ? 'from-amber-50 to-orange-50 ring-amber-200' : 'from-sky-50 to-white ring-surface-container'}">
    <div class="flex min-w-0 items-center gap-3">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-lowest ring-1 {urgent ? 'text-amber-600 ring-amber-200' : 'text-sky-600 ring-sky-100'}">
            <Clock class="size-[1.125rem]" strokeWidth={1.75} />
        </span>
        <div class="grid min-w-0">
            <p id="judul-sisa-waktu" class="font-medium text-on-surface">Sisa waktu pembayaran</p>
            <p class="text-xs text-on-surface-variant">Stok ditahan sampai waktu habis.</p>
        </div>
    </div>

    <!-- role="timer" dan aria-live="off": isinya berubah tiap detik, jadi tidak dibacakan otomatis oleh pembaca layar. -->
    <div role="timer" aria-live="off" aria-labelledby="judul-sisa-waktu" class="flex items-start gap-1.5 tabular-nums">
        {#if left.expired}
            <p class="py-1.5 font-medium text-on-surface-variant">Waktu pembayaran habis</p>
        {:else}
            {#each segments as segment, index (segment.unit)}
                {#if index > 0}<span aria-hidden="true" class="pt-1.5 text-lg font-semibold text-outline">:</span>{/if}
                <span class="grid justify-items-center gap-1">
                    <span class="min-w-11 rounded-control bg-surface-lowest px-2 py-1 text-center text-lg leading-7 font-semibold ring-1 ring-surface-container
                        {urgent ? 'text-amber-800' : 'text-on-surface'}">{pad(segment.value)}</span>
                    <span class="text-[11px] leading-none text-on-surface-variant">{segment.unit}</span>
                </span>
            {/each}
        {/if}
    </div>
</div>
