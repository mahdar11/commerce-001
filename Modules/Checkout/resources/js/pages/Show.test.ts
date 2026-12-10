import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Show from './Show.svelte';

const router = vi.hoisted(() => ({ visit: vi.fn(), reload: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return { Link, router, page: readable({ url: '/checkout', props: { auth: { customer: { name: 'Siti' } } } }) };
});

const normalize = (text: string | null | undefined) => (text ?? '').replace(/\s/g, ' ');

const props = {
    cart: {
        items: [{ id: 1, product_name: 'Gamis Katun', label: 'Hitam / S', image_url: null, qty: 1, unit_price: 150000, added_unit_price: 150000, price_changed: false, line_total: 150000 }],
        subtotal: 150000,
        item_count: 1,
        total_weight_g: 500,
    },
    addresses: [
        { id: 5, label: 'Rumah', recipient_name: 'Siti', phone: '0812', address_line: 'Jl. Melawai 5', location: 'Kebayoran Baru, Jakarta Selatan', postal_code: '12110', is_default: true },
        { id: 6, label: 'Kantor', recipient_name: 'Siti', phone: '0812', address_line: 'Jl. Sudirman 1', location: 'Setiabudi, Jakarta Selatan', postal_code: '12910', is_default: false },
    ],
};

const quotes = {
    data: [
        { service: 'OKE', name: 'JNE OKE', cost: 9000, etd_from: 3, etd_to: 5 },
        { service: 'REG', name: 'JNE Reguler', cost: 12000, etd_from: 2, etd_to: 3 },
    ],
    weight_g: 600,
};

function respond(status: number, body: unknown) {
    return { ok: status >= 200 && status < 300, status, json: async () => body };
}

describe('checkout page', () => {
    let assign: ReturnType<typeof vi.fn>;

    beforeEach(() => {
        assign = vi.fn();
        vi.stubGlobal('location', { ...window.location, assign });
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
        router.visit.mockReset();
        router.reload.mockReset();
    });

    it('quotes the main address, picks REG and shows the total', async () => {
        const fetchMock = vi.fn().mockResolvedValue(respond(200, quotes));
        vi.stubGlobal('fetch', fetchMock);
        render(Show, { props });

        expect(await screen.findByRole('radio', { name: /JNE Reguler/ })).toHaveProperty('checked', true);
        expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ address_id: 5 });
        expect(normalize(screen.getByText('Total').nextElementSibling?.textContent)).toBe('Rp 162.000');
    });

    it('re-quotes when the buyer switches address', async () => {
        const fetchMock = vi.fn().mockResolvedValue(respond(200, quotes));
        vi.stubGlobal('fetch', fetchMock);
        render(Show, { props });
        await screen.findByRole('radio', { name: /JNE OKE/ });

        await fireEvent.click(screen.getByRole('radio', { name: /Kantor/ }));

        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        expect(JSON.parse(fetchMock.mock.calls[1][1].body)).toEqual({ address_id: 6 });
    });

    it('places the order with an Idempotency-Key and the expected total, then opens Xendit', async () => {
        const fetchMock = vi.fn()
            .mockResolvedValueOnce(respond(200, quotes))
            .mockResolvedValueOnce(respond(201, { data: { ulid: '01jf', payment_url: 'https://checkout-staging.xendit.co/web/abc', payment_error: null } }));
        vi.stubGlobal('fetch', fetchMock);
        render(Show, { props });
        await screen.findByRole('radio', { name: /JNE Reguler/ });

        await fireEvent.click(screen.getByRole('button', { name: 'Buat pesanan & bayar' }));

        await waitFor(() => expect(assign).toHaveBeenCalledWith('https://checkout-staging.xendit.co/web/abc'));
        const [url, init] = fetchMock.mock.calls[1];
        expect(url).toBe('/api/v1/checkout');
        expect(JSON.parse(init.body)).toEqual({ address_id: 5, shipping_service: 'REG', notes: '', expected_total: 162000 });
        expect(init.headers['Idempotency-Key']).toMatch(/^[A-Za-z0-9_-]{8,100}$/);
    });

    it('opens the order page when the payment link could not be made yet', async () => {
        vi.stubGlobal('fetch', vi.fn()
            .mockResolvedValueOnce(respond(200, quotes))
            .mockResolvedValueOnce(respond(201, { data: { ulid: '01jf', payment_url: null, payment_error: 'Link pembayaran belum bisa dibuat.' } })));
        render(Show, { props });
        await screen.findByRole('radio', { name: /JNE Reguler/ });

        await fireEvent.click(screen.getByRole('button', { name: 'Buat pesanan & bayar' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledWith('/account/orders/01jf'));
    });

    it('refreshes the summary when the server says the total changed', async () => {
        vi.stubGlobal('fetch', vi.fn()
            .mockResolvedValueOnce(respond(200, quotes))
            .mockResolvedValueOnce(respond(409, { message: 'Total berubah menjadi Rp 170.000.', code: 'TOTAL_CHANGED' }))
            .mockResolvedValue(respond(200, quotes)));
        render(Show, { props });
        await screen.findByRole('radio', { name: /JNE Reguler/ });

        await fireEvent.click(screen.getByRole('button', { name: 'Buat pesanan & bayar' }));

        expect((await screen.findByRole('alert')).textContent).toContain('Total berubah menjadi Rp 170.000.');
        expect(router.reload).toHaveBeenCalledWith({ only: ['cart'] });
        expect(assign).not.toHaveBeenCalled();
    });

    it('asks for an address first when the address book is empty', () => {
        vi.stubGlobal('fetch', vi.fn());
        render(Show, { props: { ...props, addresses: [] } });

        expect(screen.getByText(/Belum ada alamat/)).toBeTruthy();
        expect((screen.getByRole('button', { name: 'Buat pesanan & bayar' }) as HTMLButtonElement).disabled).toBe(true);
    });
});
