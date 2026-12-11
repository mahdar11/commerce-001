import { describe, expect, it } from 'vitest';
import { axisTicks, compactRupiah, shortDate } from './chart';

describe('chart helpers', () => {
    it('picks round axis steps above the highest bar', () => {
        expect(axisTicks(0)).toEqual([0]);
        expect(axisTicks(150_000)).toEqual([0, 50_000, 100_000, 150_000]);
        expect(axisTicks(1_300_000)).toEqual([0, 500_000, 1_000_000, 1_500_000]);
        expect(axisTicks(9_800_000)).toEqual([0, 2_500_000, 5_000_000, 7_500_000, 10_000_000]);
    });

    it('shortens amounts on the axis', () => {
        expect(compactRupiah(0)).toBe('0');
        expect(compactRupiah(500)).toBe('500');
        expect(compactRupiah(150_000)).toBe('150 rb');
        expect(compactRupiah(2_500_000)).toBe('2,5 jt');
        expect(compactRupiah(1_000_000_000)).toBe('1 M');
    });

    it('labels days and months without shifting the date', () => {
        expect(shortDate('2026-12-01', 'day')).toBe('1 Des');
        expect(shortDate('2026-12-01', 'month')).toBe('Des 2026');
    });
});
