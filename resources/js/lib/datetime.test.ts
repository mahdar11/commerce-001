import { describe, expect, it } from 'vitest';
import { formatDate, formatDateTime } from './datetime';

const normalize = (text: string) => text.replace(/\s/g, ' ');

describe('formatDateTime', () => {
    it('shows server UTC times in WIB, the shop\'s time zone', () => {
        expect(normalize(formatDateTime('2026-12-10T03:00:00+00:00'))).toBe('10 Des 2026, 10.00 WIB');
    });

    it('rolls over to the next day in WIB', () => {
        expect(normalize(formatDateTime('2026-12-10T18:30:00+00:00'))).toBe('11 Des 2026, 01.30 WIB');
    });
});

describe('formatDate', () => {
    it('shows only the WIB date with the full month name', () => {
        expect(formatDate('2026-12-10T18:30:00+00:00')).toBe('11 Desember 2026');
    });
});
