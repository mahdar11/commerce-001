import { describe, expect, it } from 'vitest';
import { auditHref, displayValue } from './audit';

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
