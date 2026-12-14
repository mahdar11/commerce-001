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

    it('replaces the welcome text with the banners, keeping one page heading', () => {
        render(Home, {
            props: {
                categories: [], new_arrivals: [], best_sellers: [], price_group: 'retail',
                banners: [
                    { title: 'Diskon Lebaran', image_url: '/storage/banners/a.webp', link_url: '/t/lebaran' },
                    { title: 'Gratis ongkir', image_url: '/storage/banners/b.webp', link_url: null },
                ],
            },
        });

        const promo = screen.getByRole('region', { name: 'Promo' });
        expect(within(promo).getByRole('link', { name: 'Diskon Lebaran' }).getAttribute('href')).toBe('/t/lebaran');
        expect(within(promo).getAllByRole('link')).toHaveLength(1);
        // Gambar pertama adalah elemen terbesar di layar: jangan ditunda.
        expect(within(promo).getByRole('img', { name: 'Diskon Lebaran' }).getAttribute('loading')).toBe('eager');
        expect(within(promo).getByRole('img', { name: 'Gratis ongkir' }).getAttribute('loading')).toBe('lazy');
        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(screen.queryByRole('link', { name: 'Lihat semua produk' })).toBeNull();
    });

    it('shows the welcome text when there is no banner', () => {
        render(Home, { props: { categories: [], new_arrivals: [], best_sellers: [], price_group: 'retail', banners: [] } });

        expect(screen.queryByRole('region', { name: 'Promo' })).toBeNull();
        expect(screen.getByRole('link', { name: 'Lihat semua produk' })).toBeTruthy();
    });

    it('shows the best sellers right before the newest products, linking to the full ranking', () => {
        render(Home, {
            props: {
                categories: [], price_group: 'retail',
                new_arrivals: [card('kemeja', 'Kemeja Linen')],
                best_sellers: [card('gamis', 'Gamis Katun')],
            },
        });

        const headings = screen.getAllByRole('heading', { level: 2 }).map((heading) => heading.textContent?.trim());
        expect(headings.indexOf('Terlaris')).toBe(headings.indexOf('Produk terbaru') - 1);

        const shelf = screen.getByRole('region', { name: 'Terlaris' });
        expect(within(shelf).getByText('Paling banyak dibeli dalam 90 hari terakhir.')).toBeTruthy();
        expect(within(shelf).getByRole('link', { name: 'Gamis Katun' }).getAttribute('href')).toBe('/p/gamis');
        expect(within(shelf).getByRole('link', { name: /Lihat semua/ }).getAttribute('href')).toBe('/search?sort=bestselling');
    });

    it('hides the best sellers until something has sold', () => {
        render(Home, { props: { categories: [], new_arrivals: [card('kemeja', 'Kemeja Linen')], best_sellers: [], price_group: 'retail' } });

        expect(screen.queryByRole('region', { name: 'Terlaris' })).toBeNull();
    });

    it('lists the payment method groups offered through Xendit (FR-11)', () => {
        render(Home, { props: { categories: [], new_arrivals: [], best_sellers: [], price_group: 'retail' } });

        const payment = screen.getByRole('region', { name: 'Metode pembayaran' });
        const methods = within(payment).getAllByRole('listitem').map((item) => within(item).getByRole('heading').textContent?.trim());
        expect(methods).toEqual(['Virtual Account', 'QRIS', 'E-wallet']);
        expect(within(payment).getByText(/Xendit/)).toBeTruthy();
    });
});
