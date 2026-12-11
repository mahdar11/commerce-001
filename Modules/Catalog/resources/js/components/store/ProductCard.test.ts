import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { ProductCard as Card } from '../../types';
import ProductCard from './ProductCard.svelte';

vi.mock('@inertiajs/svelte', async () => ({ Link: (await import('@/test/LinkStub.svelte')).default }));

const card: Card = {
    slug: 'gamis-katun',
    name: 'Gamis Katun',
    price: 150000,
    price_varies: true,
    compare_at_price: 180000,
    image: { url: '/storage/products/gamis.jpg', alt: 'Gamis katun navy' },
    in_stock: true,
    colors: [{ label: 'Hitam', hex_color: '#000000' }, { label: 'Navy', hex_color: '#1F2A44' }],
    badges: [],
};

describe('product card', () => {
    afterEach(cleanup);

    it('links the product name to its page and shows the from-price, strike-through and discount', () => {
        render(ProductCard, { props: { product: card } });

        expect(screen.getByRole('link', { name: 'Gamis Katun' }).getAttribute('href')).toBe('/p/gamis-katun');
        expect(screen.getByText(/Mulai/).textContent).toMatch(/Mulai\s+Rp\s?150\.000/);
        expect(screen.getByText(/Harga sebelumnya/).parentElement?.textContent).toMatch(/180\.000/);
        expect(screen.getByText('-17%')).toBeTruthy();
        expect(screen.getByText('Warna: Hitam, Navy')).toBeTruthy();
        expect(screen.getByRole('img', { name: 'Gamis katun navy' })).toBeTruthy();
    });

    it('marks a sold-out product instead of the discount, and has a placeholder without a photo', () => {
        render(ProductCard, { props: { product: { ...card, in_stock: false, image: null, price_varies: false, colors: [] } } });

        expect(screen.getByText('Stok habis')).toBeTruthy();
        expect(screen.queryByText('-17%')).toBeNull();
        expect(screen.queryByText(/Mulai/)).toBeNull();
        expect(screen.getByText('Belum ada foto')).toBeTruthy();
    });

    it('shows the tag badges next to the discount', () => {
        render(ProductCard, { props: { product: { ...card, badges: ['Best Seller', 'Lebaran'] } } });

        expect(screen.getByText('Best Seller')).toBeTruthy();
        expect(screen.getByText('Lebaran')).toBeTruthy();
        expect(screen.getByText('-17%')).toBeTruthy();
    });
});
