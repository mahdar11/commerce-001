import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Show from './Show.svelte';

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return { Link, page: readable({ url: '/p/gamis-katun', props: { auth: { customer: null } } }) };
});

const props = {
    product: { name: 'Gamis Katun', slug: 'gamis-katun' },
    price_group: 'retail',
    max_qty: 10,
    options: [
        { code: 'color', name: 'Warna', type: 'swatch', values: [{ id: 1, label: 'Hitam', hex_color: '#111' }, { id: 2, label: 'Navy', hex_color: '#124' }] },
        { code: 'size', name: 'Ukuran', type: 'select', values: [{ id: 10, label: 'S', hex_color: null }, { id: 11, label: 'M', hex_color: null }] },
    ],
    variants: [
        { id: 100, sku: 'G-HTM-S', label: 'Hitam / S', value_ids: [1, 10], price: 150000, compare_at_price: null, available: 5, tiers: [] },
        { id: 101, sku: 'G-HTM-M', label: 'Hitam / M', value_ids: [1, 11], price: 150000, compare_at_price: null, available: 0, tiers: [] },
        { id: 102, sku: 'G-NVY-S', label: 'Navy / S', value_ids: [2, 10], price: 135000, compare_at_price: 180000, available: 2, tiers: [] },
    ],
    images: [],
    size_chart: null,
};

describe('product page', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('asks for color and size before the buyer can add to cart', () => {
        render(Show, { props });

        expect(screen.getByText('Pilih warna dan ukuran dulu.')).toBeTruthy();
        expect((screen.getByRole('button', { name: 'Tambah ke keranjang' }) as HTMLButtonElement).disabled).toBe(true);
        expect(screen.getByText(/Mulai/)).toBeTruthy();
    });

    it('disables a size that does not exist for the chosen color and flags a sold-out one', async () => {
        render(Show, { props });

        await fireEvent.click(screen.getByRole('radio', { name: /Navy/ }));
        expect((screen.getByRole('radio', { name: /^M/ }) as HTMLInputElement).disabled).toBe(true);

        await fireEvent.click(screen.getByRole('radio', { name: /Hitam/ }));
        expect((screen.getByRole('radio', { name: /^M/ }) as HTMLInputElement).disabled).toBe(false);
        expect(screen.getByRole('radio', { name: /M \(habis\)/ })).toBeTruthy();
    });

    it('adds the chosen variant and shows the struck-through price', async () => {
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 201, json: async () => ({ items: [{ qty: 4 }] }) });
        vi.stubGlobal('fetch', fetchMock);
        render(Show, { props });

        await fireEvent.click(screen.getByRole('radio', { name: /Navy/ }));
        await fireEvent.click(screen.getByRole('radio', { name: /^S/ }));
        expect(screen.getByText('Sisa 2')).toBeTruthy();
        expect(screen.getByText('-25%')).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Tambah ke keranjang' }));

        expect(await screen.findByText('Ditambahkan ke keranjang.')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Keranjang, 4 barang' })).toBeTruthy();
        expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/cart/items');
        expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ variant_id: 102, qty: 1 });
    });

    it('shows the server message when the cart refuses', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
            ok: false, status: 422, json: async () => ({ message: 'Stok tersisa 1.', errors: { qty: ['Stok tersisa 1.'] } }),
        }));
        render(Show, { props });

        await fireEvent.click(screen.getByRole('radio', { name: /Hitam/ }));
        await fireEvent.click(screen.getByRole('radio', { name: /^S/ }));
        await fireEvent.click(screen.getByRole('button', { name: 'Tambah ke keranjang' }));

        expect((await screen.findByRole('alert')).textContent).toBe('Stok tersisa 1.');
    });

    it('links the brand when the product has one', () => {
        render(Show, { props: { ...props, product: { ...props.product, brand: { name: 'Zahra', slug: 'zahra' } } } });
        expect(screen.getByRole('link', { name: 'Zahra' }).getAttribute('href')).toBe('/b/zahra');
        cleanup();

        render(Show, { props });
        expect(screen.queryByRole('link', { name: 'Zahra' })).toBeNull();
    });
});
