const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

/** Satu-satunya format uang di frontend. Nilai selalu integer rupiah dari server. */
export function formatRupiah(amount: number): string {
    return rupiah.format(amount);
}
