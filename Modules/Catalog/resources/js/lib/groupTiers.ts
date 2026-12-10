import { formatRupiah } from '@/lib/money';

export interface Tier {
    min_qty: number;
    price: number;
}

/** Ringkasan tier untuk tabel admin, mis. "≥ 1 pcs Rp 120.000 · ≥ 12 pcs Rp 110.000". */
export function tierSummary(tiers: Tier[]): string {
    if (tiers.length === 0) {
        return 'Harga retail';
    }

    return [...tiers]
        .sort((a, b) => a.min_qty - b.min_qty)
        .map((tier) => `≥ ${tier.min_qty} pcs ${formatRupiah(tier.price)}`)
        .join(' · ');
}

/** Tier yang lebih mahal dari retail tidak dipakai; reseller membayar harga retail. */
export function hasTierAboveRetail(tiers: Tier[], retail: number): boolean {
    return tiers.some((tier) => tier.price > retail);
}
