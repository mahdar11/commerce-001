import { afterEach, describe, expect, it, vi } from 'vitest';
import { printLabels } from './labels';

function stubTab() {
    const tab = { close: vi.fn(), location: { href: '' } };
    vi.stubGlobal('open', vi.fn(() => tab));

    return tab;
}

describe('printLabels', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
    });

    it('posts the picked orders with the CSRF token and shows the PDF in the tab opened on click', async () => {
        document.cookie = 'XSRF-TOKEN=abc%3D';
        const tab = stubTab();
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 200, blob: async () => new Blob(['%PDF-'], { type: 'application/pdf' }) });
        vi.stubGlobal('fetch', fetchMock);
        // jsdom tidak punya createObjectURL.
        URL.createObjectURL = vi.fn(() => 'blob:label');
        URL.revokeObjectURL = vi.fn();

        expect(await printLabels(['01a', '01b'])).toBeNull();

        const [url, init] = fetchMock.mock.calls[0];
        expect(url).toBe('/admin/orders/labels');
        expect(init.method).toBe('POST');
        expect(JSON.parse(init.body)).toEqual({ orders: ['01a', '01b'] });
        expect(init.headers['X-XSRF-TOKEN']).toBe('abc=');
        expect(init.headers.Accept.startsWith('application/json')).toBe(true);
        expect(tab.location.href).toBe('blob:label');
    });

    it('closes the tab and returns the reason when the server refuses', async () => {
        const tab = stubTab();
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
            ok: false, status: 422,
            json: async () => ({ message: 'x', errors: { orders: ['Label belum bisa dicetak untuk INV/1: resi belum terbit atau pesanan tidak sedang dikirim.'] } }),
        }));

        expect(await printLabels(['01a'])).toBe('Label belum bisa dicetak untuk INV/1: resi belum terbit atau pesanan tidak sedang dikirim.');
        expect(tab.close).toHaveBeenCalled();
    });

    it('reports a lost connection', async () => {
        const tab = stubTab();
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')));

        expect(await printLabels(['01a'])).toBe('Koneksi terputus. Coba lagi.');
        expect(tab.close).toHaveBeenCalled();
    });
});
