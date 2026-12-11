import { cleanup, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { ProductCard } from '../types';
import Home from './Home.svelte';

vi.mock('@inertiajs/svelte', async () => {
    const { readable } = await import('svelte/store');

    return {
        Link: (await import('@/test/LinkStub.svelte')).default,
        page: readable({ url: '/', props: { store: { categories: [], pages: [] } } }),
        router: { get: vi.fn() },
    };
});

const card = (slug: string, name: string): ProductCard => ({
    slug, name, price: 150000, price_varies: false, compare_at_price: null, image: null, in_stock: true, colors: [], badges: [],
});

describe('home page', () => {
    afterEach(cleanup);

    it('shows a shelf per home tag, linking to the tag page', () => {
        render(Home, {
            props: {
                categories: [],
                new_arrivals: [card('kemeja', 'Kemeja Linen')],
                best_sellers: [],
                price_group: 'retail',
                tag_shelves: [{ tag: { name: 'Koleksi Lebaran', slug: 'lebaran' }, products: [card('gamis', 'Gamis Katun')] }],
            },
        });

        const shelf = screen.getByRole('region', { name: 'Koleksi Lebaran' });
        expect(within(shelf).getByRole('link', { name: 'Gamis Katun' }).getAttribute('href')).toBe('/p/gamis');
        expect(within(shelf).getByRole('link', { name: /Lihat semua/ }).getAttribute('href')).toBe('/t/lebaran');
    });

    it('works without tag shelves', () => {
        render(Home, { props: { categories: [], new_arrivals: [], best_sellers: [], price_group: 'retail' } });

        expect(screen.getByRole('heading', { name: 'Produk terbaru' })).toBeTruthy();
    });
});
