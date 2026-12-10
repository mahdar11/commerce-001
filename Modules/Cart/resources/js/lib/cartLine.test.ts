import { describe, expect, it } from 'vitest';
import type { CartLine } from '../types';
import { lineNotice, qtyChoices } from './cartLine';

const normalize = (text: string | null) => text?.replace(/\s/g, ' ') ?? null;

function line(overrides: Partial<CartLine> = {}): CartLine {
    return {
        id: 1, variant_id: 7, sku: 'GMS-HTM-S', product_name: 'Gamis', product_slug: 'gamis', label: 'Hitam / S', image_url: null,
        qty: 2, unit_price: 150000, added_unit_price: 150000, price_changed: false, line_total: 300000, available: 5, status: 'ok',
        ...overrides,
    };
}

describe('lineNotice', () => {
    it('says nothing for a normal line', () => {
        expect(lineNotice(line())).toBeNull();
    });

    it('tells the buyer what to do when stock or product changed', () => {
        expect(lineNotice(line({ status: 'out_of_stock', available: 0 }))).toBe('Stok habis. Hapus dari keranjang untuk lanjut checkout.');
        expect(lineNotice(line({ status: 'insufficient_stock', available: 1 }))).toBe('Stok tersisa 1. Kurangi jumlahnya untuk lanjut checkout.');
        expect(lineNotice(line({ status: 'unavailable' }))).toBe('Produk ini sudah tidak dijual. Hapus dari keranjang untuk lanjut checkout.');
    });

    it('warns when the price changed since it was added (FSD §3)', () => {
        expect(normalize(lineNotice(line({ price_changed: true, added_unit_price: 140000 })))).toBe('Harga berubah dari Rp 140.000 menjadi Rp 150.000.');
    });
});

describe('qtyChoices', () => {
    it('offers 1 up to the stock, capped at the per-item limit', () => {
        expect(qtyChoices(line({ available: 3 }), 10)).toEqual([1, 2, 3]);
        expect(qtyChoices(line({ available: 40 }), 10)).toHaveLength(10);
    });

    it('keeps the current quantity selectable even above the stock, so the select shows it', () => {
        expect(qtyChoices(line({ qty: 4, available: 2, status: 'insufficient_stock' }), 10)).toEqual([1, 2, 3, 4]);
    });
});
