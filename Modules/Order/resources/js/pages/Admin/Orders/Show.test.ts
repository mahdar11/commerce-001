import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Show from './Show.svelte';

const router = vi.hoisted(() => ({ post: vi.fn() }));
const dialog = vi.hoisted(() => ({ confirmDialog: vi.fn(async () => true), reasonDialog: vi.fn(async () => null) }));
vi.mock('@/lib/dialog', () => dialog);

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return {
        Link,
        router,
        page: readable({ url: '/admin/orders/01jf', props: { auth: { admin: { name: 'Admin', email: 'a@x.test', permissions: ['orders.view'] } }, flash: { success: null } } }),
    };
});

const order = {
    ulid: '01jf', number: 'INV/20261210/ABC234', status: 'paid', status_label: 'Dibayar',
    subtotal: 150000, discount_total: 0, voucher_code: null, shipping_cost: 12000, insurance_cost: 0, grand_total: 162000, total_weight_g: 600,
    shipping_address: { recipient_name: 'Siti', phone: '0812', address_line: 'Jl. Melawai 5', district: 'Kebayoran Baru', city: 'Kota Jakarta Selatan', province: 'DKI Jakarta', postal_code: '12110' },
    notes: null, payment_expires_at: '2026-12-10T04:00:00+00:00', paid_at: '2026-12-10T03:10:00+00:00', cancelled_at: null, cancel_reason: null,
    created_at: '2026-12-10T03:00:00+00:00', can_cancel: false, can_pay: false,
    items: [{ variant_id: 7, product_name: 'Gamis Katun', variant_label: 'Hitam / S', sku: 'G-HTM-S', unit_price: 150000, qty: 1, line_total: 150000 }],
    customer: { name: 'Siti Aminah', email: 'siti@example.test' },
    shipment: { service_name: 'JNE Reguler', awb_number: null, status: 'pending', status_label: 'Menunggu resi', awb_error: 'Resi JNE belum bisa dibuat.', awb_failed_at: '2026-12-10T07:00:00+00:00', shipped_at: null, delivered_at: null, tracking: [] },
    complaint: null,
    auto_complete_at: null,
    history: [{ from_status: null, to_status: 'pending_payment', to_label: 'Menunggu pembayaran', actor: 'Pembeli', reason: null, created_at: '2026-12-10T03:00:00+00:00' }],
};

const none = { process: false, manual_awb: false, ship: false, label: false, complete: false, cancel: false };

describe('admin order detail', () => {
    afterEach(() => {
        cleanup();
        router.post.mockReset();
        vi.unstubAllGlobals();
    });

    it('says when the buyer deleted the account and until when the data is kept', () => {
        render(Show, { props: { order: { ...order, customer: null, archive: { erase_on: '2037-01-01', erased: false } }, actions: none } });
        expect(screen.getByText(/dihapus otomatis mulai 1 Januari 2037/)).toBeTruthy();
        cleanup();

        render(Show, { props: { order: { ...order, customer: null, archive: { erase_on: '2037-01-01', erased: true } }, actions: none } });
        expect(screen.getByText(/data pribadinya sudah dihapus/)).toBeTruthy();
    });

    it('shows the AWB failure and lets the admin enter the AWB by hand', async () => {
        render(Show, { props: { order, actions: { ...none, process: true, manual_awb: true } } });

        expect(screen.getByText(/Resi otomatis gagal/).textContent).toContain('Resi JNE belum bisa dibuat.');
        await fireEvent.input(screen.getByLabelText('Input resi manual'), { target: { value: '0114541800009306' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan resi' }));

        expect(router.post).toHaveBeenCalledWith('/admin/orders/01jf/awb', { awb_number: '0114541800009306' }, expect.any(Object));
    });

    it('shows only the actions the admin may take', () => {
        render(Show, { props: { order, actions: none } });

        expect(screen.queryByRole('button', { name: 'Mulai proses' })).toBeNull();
        expect(screen.queryByLabelText('Input resi manual')).toBeNull();
        expect(screen.queryByRole('button', { name: 'Batalkan pesanan' })).toBeNull();
    });

    it('asks for confirmation before cancelling with the reason', async () => {
        dialog.confirmDialog.mockResolvedValueOnce(false).mockResolvedValueOnce(true);
        render(Show, { props: { order: { ...order, status: 'pending_payment', status_label: 'Menunggu pembayaran' }, actions: { ...none, cancel: true } } });

        await fireEvent.input(screen.getByLabelText('Alasan (dicatat di riwayat)'), { target: { value: 'Pembeli minta batal' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Batalkan pesanan' }));
        await vi.waitFor(() => expect(dialog.confirmDialog).toHaveBeenCalledTimes(1));
        expect(router.post).not.toHaveBeenCalled();
        // Tombol tutup dialog "Kembali", agar tidak tertukar dengan "Batalkan pesanan".
        expect(dialog.confirmDialog).toHaveBeenCalledWith(expect.objectContaining({ confirmText: 'Batalkan pesanan', cancelText: 'Kembali', danger: true }));

        await fireEvent.click(screen.getByRole('button', { name: 'Batalkan pesanan' }));
        await vi.waitFor(() => expect(router.post).toHaveBeenCalledWith('/admin/orders/01jf/cancel', { reason: 'Pembeli minta batal' }, expect.any(Object)));
    });

    it('shows the server error for the AWB field', () => {
        render(Show, { props: { order, actions: { ...none, manual_awb: true }, errors: { awb_number: 'Nomor resi ini sudah dipakai pesanan lain.' } } });

        expect(screen.getByText('Nomor resi ini sudah dipakai pesanan lain.')).toBeTruthy();
        expect(screen.getByLabelText('Input resi manual').getAttribute('aria-invalid')).toBe('true');
    });

    it('opens the A6 label in a new tab when the AWB is ready', () => {
        render(Show, { props: { order, actions: { ...none, label: true } } });

        const link = screen.getByRole('link', { name: /Cetak label A6/ });
        expect(link.getAttribute('href')).toBe('/admin/orders/01jf/label');
        expect(link.getAttribute('target')).toBe('_blank');
    });

    it('says when a delivered order without complaint completes by itself', async () => {
        const delivered = { ...order, status: 'delivered', status_label: 'Diterima', auto_complete_at: '2026-12-13T03:00:00+00:00' };
        render(Show, { props: { order: delivered, actions: { ...none, complete: true } } });

        expect(screen.getByText(/Selesai otomatis pada 13 Des 2026, 10.00 WIB/)).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Tandai selesai sekarang' }));

        await vi.waitFor(() => expect(router.post).toHaveBeenCalled());
        expect(router.post.mock.calls[0][0]).toBe('/admin/orders/01jf/complete');
        expect(router.post.mock.calls[0][1]).toEqual({});
    });

    it("shows the buyer's complaint and closes it with a resolution note", async () => {
        const complaint = {
            category: 'wrong_size', category_label: 'Ukuran tidak sesuai pesanan', description: 'Datang L, pesan M.',
            created_at: '2026-12-11T05:00:00+00:00', resolved_at: null, resolution_note: null, resolved_by: null,
        };
        render(Show, { props: { order: { ...order, status: 'delivered', status_label: 'Diterima', complaint }, actions: { ...none, complete: true } } });

        expect(screen.getByText('Ukuran tidak sesuai pesanan')).toBeTruthy();
        expect(screen.getByText('Datang L, pesan M.')).toBeTruthy();
        await fireEvent.input(screen.getByLabelText(/Penyelesaian/), { target: { value: 'Tukar ukuran dikirim.' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Komplain selesai, tutup pesanan' }));

        await vi.waitFor(() => expect(router.post).toHaveBeenCalled());
        expect(dialog.confirmDialog).toHaveBeenLastCalledWith(expect.objectContaining({ title: 'Tandai komplain INV/20261210/ABC234 selesai?' }));
        expect(router.post.mock.calls[0][0]).toBe('/admin/orders/01jf/complete');
        expect(router.post.mock.calls[0][1]).toEqual({ note: 'Tukar ukuran dikirim.' });
    });
});
