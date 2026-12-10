import { formatRupiah } from '@/lib/money';
import type { CartLine } from '../types';

/** Peringatan untuk satu baris keranjang; null bila baris bisa langsung di-checkout tanpa catatan. */
export function lineNotice(line: CartLine): string | null {
    switch (line.status) {
        case 'out_of_stock':
            return 'Stok habis. Hapus dari keranjang untuk lanjut checkout.';
        case 'insufficient_stock':
            return `Stok tersisa ${line.available}. Kurangi jumlahnya untuk lanjut checkout.`;
        case 'unavailable':
            return 'Produk ini sudah tidak dijual. Hapus dari keranjang untuk lanjut checkout.';
    }

    return line.price_changed ? `Harga berubah dari ${formatRupiah(line.added_unit_price)} menjadi ${formatRupiah(line.unit_price)}.` : null;
}

/** Pilihan jumlah: 1 sampai stok (maks batas per varian), dan jumlah saat ini tetap ada di daftar. */
export function qtyChoices(line: CartLine, maxPerItem: number): number[] {
    const upper = Math.max(Math.min(line.available, maxPerItem), line.qty, 1);

    return Array.from({ length: upper }, (_, index) => index + 1);
}
