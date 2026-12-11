import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { ListingFilterValues, ProductPage } from '../../types';
import ListingView from './ListingView.svelte';

const { routerGet } = vi.hoisted(() => ({ routerGet: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => ({
    Link: (await import('@/test/LinkStub.svelte')).default,
    router: { get: routerGet },
}));

const filters: ListingFilterValues = {
    q: null, category: null, gender: null, min_price: null, max_price: null, size: [], color: [], brand: [], in_stock: false, sort: 'newest',
};
const facets = {
    sizes: [{ value: 'S', label: 'S' }, { value: 'M', label: 'M' }],
    colors: [{ value: 'HTM', label: 'Hitam', hex_color: '#000000' }],
    brands: [{ value: 'amira', label: 'Amira' }, { value: 'zahra', label: 'Zahra' }],
};
const products: ProductPage = {
    data: [{ slug: 'gamis-katun', name: 'Gamis Katun', price: 150000, price_varies: false, compare_at_price: null, image: null, in_stock: true, colors: [], badges: [] }],
    current_page: 1,
    last_page: 3,
    per_page: 24,
    total: 50,
};
const base = { basePath: '/c/gamis', filters, facets, products, priceGroup: 'retail' };

describe('listing view', () => {
    afterEach(() => {
        cleanup();
        routerGet.mockClear();
    });

    it('applies a size the moment it is ticked', async () => {
        render(ListingView, { props: base });

        await fireEvent.click(screen.getByRole('checkbox', { name: 'M' }));

        expect(routerGet).toHaveBeenCalledWith('/c/gamis?size=M', {}, expect.objectContaining({ preserveScroll: true }));
    });

    it('adds a brand to the ones already chosen', async () => {
        render(ListingView, { props: { ...base, filters: { ...filters, brand: ['zahra'] } } });

        expect((screen.getByRole('checkbox', { name: 'Zahra' }) as HTMLInputElement).checked).toBe(true);
        expect(screen.getByRole('button', { name: 'Filter (1)' })).toBeTruthy();
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Amira' }));

        expect(routerGet).toHaveBeenCalledWith('/c/gamis?brand=amira,zahra', {}, expect.anything());
    });

    it('hides the brand choice when there is only one brand, unless it is already chosen', () => {
        const oneBrand = { ...facets, brands: [{ value: 'zahra', label: 'Zahra' }] };

        render(ListingView, { props: { ...base, facets: oneBrand } });
        expect(screen.queryByRole('group', { name: 'Brand' })).toBeNull();
        cleanup();

        render(ListingView, { props: { ...base, facets: oneBrand, filters: { ...filters, brand: ['zahra'] } } });
        expect(screen.getByRole('group', { name: 'Brand' })).toBeTruthy();
    });

    it('applies a new sort order', async () => {
        render(ListingView, { props: { ...base, filters: { ...filters, color: ['HTM'] } } });

        await fireEvent.change(screen.getByRole('combobox', { name: 'Urutkan' }), { target: { value: 'price_asc' } });

        expect(routerGet).toHaveBeenCalledWith('/c/gamis?color=HTM&sort=price_asc', {}, expect.anything());
    });

    it('waits for "Terapkan" before applying a typed price', async () => {
        render(ListingView, { props: base });

        const min = screen.getByRole('spinbutton', { name: 'Minimal' });
        await fireEvent.input(min, { target: { value: '100000' } });
        await fireEvent.change(min);
        expect(routerGet).not.toHaveBeenCalled();

        await fireEvent.click(screen.getByRole('button', { name: 'Terapkan' }));
        expect(routerGet).toHaveBeenCalledWith('/c/gamis?min_price=100000', {}, expect.anything());
    });

    it('keeps the filters in the page links', () => {
        render(ListingView, { props: { ...base, filters: { ...filters, color: ['HTM'] } } });

        const pages = screen.getByRole('navigation', { name: 'Halaman' });
        expect(within(pages).getByRole('link', { name: /Berikutnya/ }).getAttribute('href')).toBe('/c/gamis?color=HTM&page=2');
        expect(within(pages).getByText('1').getAttribute('aria-current')).toBe('page');
    });

    it('explains an empty result and offers to clear the filters, keeping the keyword', () => {
        render(ListingView, {
            props: { ...base, basePath: '/search', filters: { ...filters, q: 'gamis', sort: 'relevance', size: ['XL'] }, products: { ...products, data: [], total: 0, last_page: 1 } },
        });

        expect(screen.getByText('Tidak ada produk yang cocok.')).toBeTruthy();
        const reset = screen.getAllByRole('link', { name: 'Hapus semua filter' });
        expect(reset[0]?.getAttribute('href')).toBe('/search?q=gamis');
    });

    it('offers category and gender only where asked, and notes that price filters use retail for resellers', () => {
        render(ListingView, {
            props: { ...base, priceGroup: 'reseller', showGender: true, categories: [{ name: 'Wanita', slug: 'wanita', children: [{ name: 'Gamis', slug: 'gamis' }] }] },
        });

        expect(screen.getByRole('combobox', { name: 'Kategori' })).toBeTruthy();
        expect(screen.getByRole('option', { name: '— Gamis' })).toBeTruthy();
        expect(screen.getByRole('combobox', { name: 'Untuk' })).toBeTruthy();
        expect(screen.getByText('Filter harga memakai harga retail.')).toBeTruthy();
        expect(screen.getByText('Harga reseller')).toBeTruthy();
    });
});
