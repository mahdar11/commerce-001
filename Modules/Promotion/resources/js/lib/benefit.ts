import { formatRupiah } from '@/lib/money';

/** Besar potongan untuk daftar voucher, mis. "10%, maks. Rp 25.000". */
export function voucherBenefit(voucher: { type: 'fixed' | 'percent'; value: number; max_discount: number | null }): string {
    if (voucher.type === 'fixed') {
        return formatRupiah(voucher.value);
    }

    return voucher.max_discount === null ? `${voucher.value}%` : `${voucher.value}%, maks. ${formatRupiah(voucher.max_discount)}`;
}
