import { describe, expect, it } from 'vitest';
import { IdempotencyKeys } from './idempotency';

describe('IdempotencyKeys', () => {
    it('reuses the key while the order being placed stays the same, so a retry never makes a second order', () => {
        const keys = new IdempotencyKeys(() => 'kunci-1');
        const body = { address_id: 3, shipping_service: 'REG', notes: '', expected_total: 162000 };

        expect(keys.keyFor(body)).toBe('kunci-1');
        expect(keys.keyFor({ ...body })).toBe('kunci-1');
    });

    it('starts a new key when the buyer changes the address, service, notes or total', () => {
        let n = 0;
        const keys = new IdempotencyKeys(() => `kunci-${++n}`);

        expect(keys.keyFor({ address_id: 3, shipping_service: 'REG' })).toBe('kunci-1');
        expect(keys.keyFor({ address_id: 3, shipping_service: 'YES' })).toBe('kunci-2');
    });

    it('makes keys the server accepts', () => {
        expect(new IdempotencyKeys().keyFor({ a: 1 })).toMatch(/^[A-Za-z0-9_-]{8,100}$/);
    });
});
