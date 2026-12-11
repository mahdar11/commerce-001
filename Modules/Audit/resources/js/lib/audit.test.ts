import { describe, expect, it } from 'vitest';
import { formatRupiah } from '@/lib/money';
import { auditHref, displayValue, formatChangeValue } from './audit';

describe('auditHref', () => {
    it('writes only the filters that are set', () => {
        expect(auditHref({ admin: null, area: null, outcome: null, from: null, to: null })).toBe('/admin/audit');
        expect(auditHref({ admin: 7, area: 'orders', outcome: null, from: '2026-12-01', to: '' })).toBe('/admin/audit?admin=7&area=orders&from=2026-12-01');
    });
});

it('shows text as is and everything else as compact JSON', () => {
    expect(displayValue('Kiriman konveksi')).toBe('Kiriman konveksi');
    expect(displayValue(20)).toBe('20');
    expect(displayValue({ file: 'a.jpg' })).toBe('{"file":"a.jpg"}');
    expect(displayValue(null)).toBe('—');
});

it('shows prices in rupiah, stock in pcs and reseller tiers as a list', () => {
    expect(formatChangeValue('price', 145000)).toBe(formatRupiah(145000));
    expect(formatChangeValue('compare_at_price', null)).toBe('—');
    expect(formatChangeValue('on_hand', 24)).toBe('24 pcs');
    expect(formatChangeValue('reseller_tiers', [])).toBe('Tidak ada (harga retail)');
    expect(formatChangeValue('reseller_tiers', [{ min_qty: 1, price: 125000 }, { min_qty: 12, price: 115000 }]))
        .toBe(`≥1 pcs ${formatRupiah(125000)} · ≥12 pcs ${formatRupiah(115000)}`);
});
