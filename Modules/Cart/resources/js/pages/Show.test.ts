import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { Cart, CartLine } from '../types';
import Show from './Show.svelte';

const dialog = vi.hoisted(() => ({ confirmDialog: vi.fn(async () => true), reasonDialog: vi.fn(async () => null) }));
vi.mock('@/lib/dialog', () => dialog);

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return { Link, page: readable({ url: '/cart', props: { auth: { customer: null } } }) };
});

const normalize = (text: string | null) => text?.replace(/\s/g, ' ') ?? '';

function line(overrides: Partial<CartLine> = {}): CartLine {
    return {
        id: 1, variant_id: 7, sku: 'G-HTM-S', product_name: 'Gamis Katun', product_slug: 'gamis-katun', label: 'Hitam / S', image_url: null,
        qty: 2, unit_price: 150000, added_unit_price: 150000, price_changed: false, line_total: 300000, available: 5, status: 'ok',
        ...overrides,
    };
}

function cart(items: CartLine[]): Cart {
    const ok = items.filter((item) => item.status === 'ok');

    return {
        items,
        subtotal: ok.reduce((sum, item) => sum + item.line_total, 0),
        total_weight_g: 0,
        item_count: ok.reduce((sum, item) => sum + item.qty, 0),
        checkout_ready: items.length > 0 && ok.length === items.length,
    };
}

describe('cart page', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('changes a quantity through the API and shows the new subtotal', async () => {
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 200, json: async () => cart([line({ qty: 3, line_total: 450000 })]) });
        vi.stubGlobal('fetch', fetchMock);
        render(Show, { props: { cart: cart([line()]), max_qty: 10 } });

        await fireEvent.change(screen.getByRole('combobox', { name: 'Jumlah' }), { target: { value: '3' } });

        expect(normalize((await screen.findByText(/Subtotal \(3 barang\)/)).nextElementSibling?.textContent ?? null)).toBe('Rp 450.000');
        expect(screen.getByRole('link', { name: 'Keranjang, 3 barang' })).toBeTruthy();
        expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/cart/items/1');
        expect(fetchMock.mock.calls[0][1].method).toBe('PATCH');
        expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ qty: 3 });
    });

    it('blocks checkout while a line is out of stock, until it is removed', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, status: 200, json: async () => cart([line()]) }));
        render(Show, { props: { cart: cart([line(), line({ id: 2, label: 'Hitam / M', status: 'out_of_stock', available: 0 })]), max_qty: 10 } });

        expect((screen.getByRole('button', { name: 'Lanjut ke checkout' }) as HTMLButtonElement).disabled).toBe(true);
        expect(screen.getByText('Stok habis. Hapus dari keranjang untuk lanjut checkout.')).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Hapus Gamis Katun Hitam / M' }));

        expect((await screen.findByRole('link', { name: 'Lanjut ke checkout' })).getAttribute('href')).toBe('/checkout');
        expect(dialog.confirmDialog).toHaveBeenCalledWith(expect.objectContaining({ title: 'Hapus Gamis Katun dari keranjang?', text: 'Hitam / M · 2 pcs', danger: true }));
    });

    it('keeps the line when removal is not confirmed', async () => {
        const fetchMock = vi.fn();
        vi.stubGlobal('fetch', fetchMock);
        dialog.confirmDialog.mockResolvedValueOnce(false);
        render(Show, { props: { cart: cart([line()]), max_qty: 10 } });

        await fireEvent.click(screen.getByRole('button', { name: 'Hapus Gamis Katun Hitam / S' }));

        await vi.waitFor(() => expect(dialog.confirmDialog).toHaveBeenCalled());
        expect(fetchMock).not.toHaveBeenCalled();
        expect(screen.getByText('Gamis Katun')).toBeTruthy();
    });

    it('shows an empty cart', () => {
        render(Show, { props: { cart: cart([]), max_qty: 10 } });

        expect(screen.getByText('Keranjang masih kosong.')).toBeTruthy();
    });
});
