/** Garis sumbu: angka bulat dari 0 sampai sedikit di atas (atau sama dengan) nilai tertinggi. */
export function axisTicks(max: number): number[] {
    if (max <= 0) {
        return [0];
    }

    const magnitude = 10 ** Math.floor(Math.log10(max / 4));
    const candidates = [1, 2, 2.5, 5, 10].map((factor) => factor * magnitude);
    const step = Math.max(1, candidates.find((candidate) => max / candidate <= 4) ?? 10 * magnitude);

    return Array.from({ length: Math.ceil(max / step) + 1 }, (_, i) => Math.round(i * step));
}

const compact = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

/** Rupiah ringkas untuk sumbu grafik, mis. "150 rb" atau "2,5 jt". */
export function compactRupiah(amount: number): string {
    for (const [size, unit] of [[1_000_000_000, 'M'], [1_000_000, 'jt'], [1_000, 'rb']] as const) {
        if (amount >= size) {
            return `${compact.format(amount / size)} ${unit}`;
        }
    }

    return compact.format(amount);
}

const day = new Intl.DateTimeFormat('id-ID', { timeZone: 'UTC', day: 'numeric', month: 'short' });
const month = new Intl.DateTimeFormat('id-ID', { timeZone: 'UTC', month: 'short', year: 'numeric' });

/** Tanggal Y-m-d dari server, sudah dalam WIB; dibaca sebagai UTC supaya tidak bergeser. */
export function shortDate(date: string, bucket: 'day' | 'month'): string {
    return (bucket === 'month' ? month : day).format(new Date(`${date}T00:00:00Z`));
}
