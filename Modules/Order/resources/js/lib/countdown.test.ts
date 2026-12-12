import { describe, expect, it } from 'vitest';
import { countdown } from './countdown';

const deadline = '2026-12-10T04:00:00+00:00';
const at = (iso: string) => Date.parse(iso);

describe('payment countdown', () => {
    it('splits the time left into hours, minutes, and seconds', () => {
        expect(countdown(deadline, at('2026-12-10T02:29:15Z'))).toEqual({ hours: 1, minutes: 30, seconds: 45, expired: false });
    });

    it('rounds up a partial second so it never shows 00:00 before the deadline', () => {
        expect(countdown(deadline, at('2026-12-10T03:59:59.400Z'))).toEqual({ hours: 0, minutes: 0, seconds: 1, expired: false });
    });

    it('stops at zero once the deadline has passed', () => {
        expect(countdown(deadline, at('2026-12-10T04:00:00Z'))).toEqual({ hours: 0, minutes: 0, seconds: 0, expired: true });
        expect(countdown(deadline, at('2026-12-10T05:00:00Z'))).toEqual({ hours: 0, minutes: 0, seconds: 0, expired: true });
    });
});
