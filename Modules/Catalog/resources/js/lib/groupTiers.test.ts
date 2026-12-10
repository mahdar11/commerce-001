import { describe, expect, it } from 'vitest';
import { hasTierAboveRetail, tierSummary } from './groupTiers';

const normalize = (text: string) => text.replace(/\s/g, ' ');

describe('tierSummary', () => {
    it('says retail when a variant has no reseller tier', () => {
        expect(tierSummary([])).toBe('Harga retail');
    });

    it('lists tiers from the smallest quantity', () => {
        expect(normalize(tierSummary([{ min_qty: 12, price: 110000 }, { min_qty: 1, price: 120000 }]))).toBe(
            '≥ 1 pcs Rp 120.000 · ≥ 12 pcs Rp 110.000',
        );
    });
});

describe('hasTierAboveRetail', () => {
    it('flags a tier that costs more than the retail price', () => {
        expect(hasTierAboveRetail([{ min_qty: 1, price: 120000 }], 100000)).toBe(true);
        expect(hasTierAboveRetail([{ min_qty: 1, price: 100000 }], 100000)).toBe(false);
    });
});
