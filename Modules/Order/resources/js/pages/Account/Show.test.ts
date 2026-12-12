import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { tick } from 'svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { OrderDetail } from '../../types';
import Show from './Show.svelte';

const router = vi.hoisted(() => ({ reload: vi.fn() }));

const categories = [{ value: 'wrong_size', label: 'Ukuran tidak sesuai pesanan' }, { value: 'damaged', label: 'Barang rusak atau cacat' }];

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return { Link, router, page: readable({ url: '/account/orders/01jf', props: { auth: { customer: { name: 'Siti' } } } }) };
});

const normalize = (text: string | null | undefined) => (text ?? '').replace(/\s/g, ' ');

function order(overrides: Partial<OrderDetail> = {}): OrderDetail {
    return {
        ulid: '01jf', number: 'INV/20261210/ABC234', status: 'pending_payment', status_label: 'Menunggu pembayaran',
        subtotal: 150000, discount_total: 0, voucher_code: null, shipping_cost: 12000, insurance_cost: 0, grand_total: 162000, total_weight_g: 600,
        shipping_address: { recipient_name: 'Siti', phone: '0812', address_line: 'Jl. Melawai 5', district: 'Kebayoran Baru', city: 'Kota Jakarta Selatan', province: 'DKI Jakarta', postal_code: '12110' },
        notes: null, payment_expires_at: '2026-12-10T04:00:00+00:00', paid_at: null, cancelled_at: null, cancel_reason: null,
        created_at: '2026-12-10T03:00:00+00:00', can_cancel: true, can_pay: true, complaint: null, can_complain_until: null, invoice_url: null,
        shipment: { service_name: 'JNE Reguler', awb_number: null, status: 'pending', status_label: 'Menunggu resi', delivered_at: null, tracking: [] },
        items: [{ variant_id: 7, product_name: 'Gamis Katun', variant_label: 'Hitam / S', sku: 'G-HTM-S', unit_price: 150000, qty: 1, line_total: 150000 }],
        ...overrides,
    };
}

describe('order detail page', () => {
    // Setengah jam sebelum batas bayar fixture (04.00 UTC = 11.00 WIB). Hanya Date yang dipalsukan.
    beforeEach(() => {
        vi.useFakeTimers({ now: new Date('2026-12-10T03:30:15Z'), toFake: ['Date'] });
    });

    afterEach(() => {
        cleanup();
        vi.useRealTimers();
        vi.unstubAllGlobals();
        router.reload.mockReset();
    });

    it('counts down to the payment deadline without announcing every second', () => {
        render(Show, { props: { order: order() } });

        const timer = screen.getByRole('timer', { name: 'Sisa waktu pembayaran' });
        expect(timer.getAttribute('aria-live')).toBe('off');
        // Titik dua pemisah aria-hidden, jadi yang dibacakan: "29 menit 45 detik".
        expect(normalize(timer.textContent)).toMatch(/^\s*29\s*menit\s*:?\s*45\s*detik\s*$/);
    });

    it('ticks every second and reloads the order when time runs out', async () => {
        vi.useFakeTimers({ now: new Date('2026-12-10T03:59:58Z'), toFake: ['Date', 'setInterval', 'clearInterval'] });
        render(Show, { props: { order: order() } });
        const timer = screen.getByRole('timer', { name: 'Sisa waktu pembayaran' });
        expect(normalize(timer.textContent)).toContain('02');

        vi.advanceTimersByTime(1000);
        await tick();
        expect(normalize(timer.textContent)).toContain('01');
        expect(router.reload).not.toHaveBeenCalled();

        vi.advanceTimersByTime(3000);
        await tick();
        expect(screen.getByText('Waktu pembayaran habis')).toBeTruthy();
        // Server yang memutuskan: can_pay dimuat ulang, cukup sekali.
        expect(router.reload).toHaveBeenCalledTimes(1);
        expect(router.reload).toHaveBeenCalledWith({ only: ['order'] });
    });

    it('shows no countdown once the order cannot be paid', () => {
        render(Show, { props: { order: order({ status: 'paid', status_label: 'Dibayar', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false }) } });

        expect(screen.queryByRole('timer')).toBeNull();
    });

    it('shows the amount and deadline in WIB, and opens the Xendit link to pay', async () => {
        const assign = vi.fn();
        vi.stubGlobal('location', { ...window.location, assign });
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 200, json: async () => ({ data: { payment_url: 'https://checkout-staging.xendit.co/web/abc' } }) });
        vi.stubGlobal('fetch', fetchMock);
        render(Show, { props: { order: order() } });

        expect(normalize(screen.getByText(/sebelum/).textContent)).toContain('Bayar Rp 162.000 sebelum 10 Des 2026, 11.00 WIB.');

        await fireEvent.click(screen.getByRole('button', { name: 'Bayar sekarang' }));

        await waitFor(() => expect(assign).toHaveBeenCalledWith('https://checkout-staging.xendit.co/web/abc'));
        expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/orders/01jf/payment');
    });

    it('explains why payment is refused and reloads the order', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
            ok: false, status: 409, json: async () => ({ message: 'Batas waktu pembayaran sudah lewat.', code: 'PAYMENT_NOT_ALLOWED' }),
        }));
        render(Show, { props: { order: order() } });

        await fireEvent.click(screen.getByRole('button', { name: 'Bayar sekarang' }));

        expect((await screen.findByRole('alert')).textContent).toBe('Batas waktu pembayaran sudah lewat.');
        expect(router.reload).toHaveBeenCalledWith({ only: ['order'] });
    });

    it('shows a paid order without pay or cancel buttons', () => {
        render(Show, { props: { order: order({ status: 'paid', status_label: 'Dibayar', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false }) } });

        expect(normalize(screen.getByText(/Pembayaran diterima/).textContent)).toBe('Pembayaran diterima 10 Des 2026, 10.10 WIB. Pesanan sedang kami siapkan.');
        expect(screen.queryByRole('button', { name: 'Bayar sekarang' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'Batalkan pesanan' })).toBeNull();
    });

    it('offers the invoice PDF only once the order is paid', () => {
        render(Show, { props: { order: order() } });
        expect(screen.queryByRole('link', { name: /Unduh invoice/ })).toBeNull();
        cleanup();

        render(Show, { props: { order: order({ status: 'paid', status_label: 'Dibayar', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false, invoice_url: '/account/orders/01jf/invoice' }) } });
        const link = screen.getByRole('link', { name: 'Unduh invoice (PDF)' });
        expect(link.getAttribute('href')).toBe('/account/orders/01jf/invoice');
        expect(link.hasAttribute('download')).toBe(true);
    });

    it('shows the JNE AWB once it is issued, and says it is being made right after payment', () => {
        const paid = { status: 'paid', status_label: 'Dibayar', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false };
        render(Show, { props: { order: order(paid) } });
        expect(screen.getByText('Sedang dibuat')).toBeTruthy();
        cleanup();

        render(Show, { props: { order: order({ ...paid, shipment: { service_name: 'JNE Reguler', awb_number: '0114541800009306', status: 'awb_created', status_label: 'Resi terbit', delivered_at: null, tracking: [] } }) } });
        expect(screen.getByText('0114541800009306')).toBeTruthy();
        expect(screen.getByText('Resi terbit')).toBeTruthy();
    });

    it('shows when the parcel was received and the JNE history in WIB, newest first', () => {
        render(Show, { props: { order: order({
            status: 'delivered', status_label: 'Diterima', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false,
            shipment: {
                service_name: 'JNE Reguler', awb_number: '0114541800009306', status: 'delivered', status_label: 'Diterima',
                delivered_at: '2026-12-12T07:05:00+00:00',
                tracking: [
                    { occurred_at: '2026-12-12T07:05:00+00:00', description: 'DELIVERED TO [SITI AMINAH]', location: null },
                    { occurred_at: '2026-12-10T10:00:00+00:00', description: 'SHIPMENT RECEIVED BY JNE COUNTER', location: 'BANDUNG' },
                ],
            },
        }) } });

        const items = within(screen.getByRole('list', { name: 'Lacak paket' })).getAllByRole('listitem');
        expect(items.map((item) => normalize(item.textContent).trim())).toEqual([
            expect.stringContaining('DELIVERED TO [SITI AMINAH]'),
            expect.stringContaining('10 Des 2026, 17.00 WIB · BANDUNG'),
        ]);
        expect(screen.getAllByText('12 Des 2026, 14.05 WIB').length).toBeGreaterThan(0);
    });

    it('tells the buyer the history appears after JNE scans the parcel', () => {
        render(Show, { props: { order: order({
            status: 'shipped', status_label: 'Dikirim', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false,
            shipment: { service_name: 'JNE Reguler', awb_number: '0114541800009306', status: 'awb_created', status_label: 'Resi terbit', delivered_at: null, tracking: [] },
        }) } });

        expect(screen.getByText(/setelah paket dipindai JNE/)).toBeTruthy();
    });

    describe('complaints', () => {
        const delivered = {
            status: 'delivered', status_label: 'Diterima', paid_at: '2026-12-10T03:10:00+00:00', can_pay: false, can_cancel: false,
            can_complain_until: '2026-12-13T03:00:00+00:00',
        };

        it('lets the buyer complain until the deadline and sends the chosen problem', async () => {
            const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 201, json: async () => ({ data: {} }) });
            vi.stubGlobal('fetch', fetchMock);
            render(Show, { props: { order: order(delivered), complaint_categories: categories } });

            expect(normalize(screen.getByText(/Ajukan komplain sampai/).textContent)).toContain('13 Des 2026, 10.00 WIB');
            await fireEvent.click(screen.getByRole('button', { name: 'Ajukan komplain' }));
            await fireEvent.click(screen.getByLabelText('Ukuran tidak sesuai pesanan'));
            await fireEvent.input(screen.getByLabelText('Ceritakan masalahnya'), { target: { value: 'Datang L, saya pesan M.' } });
            await fireEvent.click(screen.getByRole('button', { name: 'Kirim komplain' }));

            await waitFor(() => expect(router.reload).toHaveBeenCalledWith({ only: ['order'] }));
            expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/orders/01jf/complaint');
            expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ category: 'wrong_size', description: 'Datang L, saya pesan M.' });
        });

        it('shows what is missing next to the field', async () => {
            vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
                ok: false, status: 422,
                json: async () => ({ message: 'x', errors: { category: ['Pilih jenis masalahnya.'], description: ['Ceritakan masalahnya.'] } }),
            }));
            render(Show, { props: { order: order(delivered), complaint_categories: categories } });

            await fireEvent.click(screen.getByRole('button', { name: 'Ajukan komplain' }));
            await fireEvent.click(screen.getByRole('button', { name: 'Kirim komplain' }));

            expect(await screen.findByText('Pilih jenis masalahnya.')).toBeTruthy();
            expect(screen.getByLabelText('Ceritakan masalahnya').getAttribute('aria-invalid')).toBe('true');
        });

        it('shows the complaint and, once resolved, what the shop did', () => {
            render(Show, { props: { order: order({ ...delivered, status: 'completed', status_label: 'Selesai', can_complain_until: null, complaint: {
                category: 'wrong_size', category_label: 'Ukuran tidak sesuai pesanan', description: 'Datang L, saya pesan M.',
                created_at: '2026-12-11T05:00:00+00:00', resolved_at: '2026-12-12T02:00:00+00:00', resolution_note: 'Tukar ukuran M sudah dikirim.',
            } }) } });

            expect(screen.getByText('Komplain Anda')).toBeTruthy();
            expect(screen.getByText('Tukar ukuran M sudah dikirim.')).toBeTruthy();
            expect(screen.queryByRole('button', { name: 'Ajukan komplain' })).toBeNull();
        });
    });
});
