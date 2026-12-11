import { expect, it } from 'vitest';
import { presets } from './period';

it('offers the usual periods, by the date in WIB', () => {
    // 31 Des 2026 18.00 UTC sudah 1 Jan 2027 di WIB.
    expect(presets(new Date('2026-12-31T18:00:00Z'))).toEqual([
        { label: 'Hari ini', from: '2027-01-01', to: '2027-01-01' },
        { label: '7 hari', from: '2026-12-26', to: '2027-01-01' },
        { label: '30 hari', from: '2026-12-03', to: '2027-01-01' },
        { label: 'Bulan ini', from: '2027-01-01', to: '2027-01-01' },
        { label: '1 tahun', from: '2026-01-02', to: '2027-01-01' },
    ]);
});
