import { describe, expect, it } from 'vitest';
import { formatRupiah } from './money';

const normalize = (text: string) => text.replace(/\s/g, ' ');

describe('formatRupiah', () => {
    it('formats whole rupiah with Indonesian thousand separators', () => {
        expect(normalize(formatRupiah(150000))).toBe('Rp 150.000');
        expect(normalize(formatRupiah(0))).toBe('Rp 0');
    });

    it('never shows decimals, because money is an integer of rupiah', () => {
        expect(normalize(formatRupiah(1234567))).toBe('Rp 1.234.567');
    });
});
