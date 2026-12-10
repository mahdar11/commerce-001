import { afterEach, describe, expect, it, vi } from 'vitest';
import { apiRequest, firstError } from './api';

function mockFetch(status: number, body: unknown) {
    const fetchMock = vi.fn().mockResolvedValue({ ok: status >= 200 && status < 300, status, json: async () => body });
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
}

describe('apiRequest', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
    });

    it('sends JSON with the session cookie and the decoded XSRF token', async () => {
        document.cookie = `XSRF-TOKEN=${encodeURIComponent('abc=123')}; path=/`;
        const fetchMock = mockFetch(201, { items: [] });

        const result = await apiRequest('POST', '/api/v1/cart/items', { variant_id: 7, qty: 2 });

        expect(result).toEqual({ ok: true, status: 201, data: { items: [] } });
        const [url, init] = fetchMock.mock.calls[0];
        expect(url).toBe('/api/v1/cart/items');
        expect(init.method).toBe('POST');
        expect(init.credentials).toBe('same-origin');
        expect(init.body).toBe('{"variant_id":7,"qty":2}');
        expect(init.headers).toMatchObject({
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': 'abc=123',
        });
    });

    it('passes extra headers such as Idempotency-Key', async () => {
        const fetchMock = mockFetch(200, {});

        await apiRequest('POST', '/api/v1/checkout', {}, { 'Idempotency-Key': 'kunci-0001' });

        expect(fetchMock.mock.calls[0][1].headers['Idempotency-Key']).toBe('kunci-0001');
    });

    it('returns the error body instead of throwing on 4xx', async () => {
        mockFetch(422, { message: 'Stok tersisa 2.', errors: { qty: ['Stok tersisa 2.'] } });

        const result = await apiRequest('PATCH', '/api/v1/cart/items/3', { qty: 5 });

        expect(result.ok).toBe(false);
        expect(result.status).toBe(422);
        expect(firstError(result.data)).toBe('Stok tersisa 2.');
    });

    it('turns a network failure into a friendly error', async () => {
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')));

        const result = await apiRequest('DELETE', '/api/v1/cart/items/3');

        expect(result).toEqual({ ok: false, status: 0, data: { message: 'Koneksi terputus. Coba lagi.' } });
    });
});

describe('firstError', () => {
    it('prefers the first field error, then the message, then a fallback', () => {
        expect(firstError({ message: 'Umum', errors: { qty: ['Qty salah'] } })).toBe('Qty salah');
        expect(firstError({ message: 'Umum' })).toBe('Umum');
        expect(firstError(null)).toBe('Terjadi kesalahan. Coba lagi.');
    });
});
