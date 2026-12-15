import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import { writable, type Writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import * as inertia from '@inertiajs/svelte';
import StoreLayout from './StoreLayout.svelte';

const { routerGet } = vi.hoisted(() => ({ routerGet: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => ({
    Link: (await import('@/test/LinkStub.svelte')).default,
    router: { get: routerGet },
    page: writable({}),
}));

const page = inertia.page as unknown as Writable<unknown>;
const children = createRawSnippet(() => ({ render: () => '<p>isi</p>' }));

interface State {
    url?: string;
    customer?: { name: string } | null;
    pages?: { slug: string; title: string }[];
}

function show({ url = '/c/gamis?size=M', customer = null, pages = [] }: State = {}) {
    page.set({
        url,
        props: {
            auth: { customer },
            store: {
                categories: [{ name: 'Wanita', slug: 'wanita', children: [{ name: 'Gamis', slug: 'gamis' }] }, { name: 'Pria', slug: 'pria', children: [] }],
                pages,
            },
        },
    });
    render(StoreLayout, { props: { children } });
}

describe('store layout', () => {
    afterEach(() => {
        cleanup();
        routerGet.mockClear();
    });

    it('lists the categories and marks the parent of the open subcategory', () => {
        show();

        const nav = screen.getByRole('navigation', { name: 'Kategori' });
        expect(nav.querySelector('a[href="/c/wanita"]')?.getAttribute('aria-current')).toBe('true');
        expect(nav.querySelector('a[href="/c/pria"]')?.getAttribute('aria-current')).toBeNull();
    });

    it('shows the Velvet Muse logo as the link home', () => {
        show();

        const logo = screen.getByRole('banner').querySelector('a[href="/"] img');
        expect(logo?.getAttribute('alt')).toBe('Velvet Muse');
        expect(logo?.getAttribute('src')).toBe('/images/brand/velvet-muse.webp');
        expect(screen.queryByText('Toko Fashion')).toBeNull();
    });

    it('searches from the header', async () => {
        show();

        const box = screen.getByRole('searchbox', { name: 'Cari produk' });
        await fireEvent.input(box, { target: { value: '  gamis hitam ' } });
        await fireEvent.submit(box.closest('form') as HTMLFormElement);

        expect(routerGet).toHaveBeenCalledWith('/search?q=gamis%20hitam');
    });
});

describe('store footer', () => {
    afterEach(cleanup);

    it('links categories, info pages, and guest account actions', () => {
        show({ url: '/', pages: [{ slug: 'cara-belanja', title: 'Cara belanja' }] });
        const footer = screen.getByRole('contentinfo');

        const shop = within(footer).getByRole('navigation', { name: 'Belanja' });
        expect(within(shop).getByRole('link', { name: 'Wanita' }).getAttribute('href')).toBe('/c/wanita');
        expect(within(shop).getByRole('link', { name: 'Semua produk' }).getAttribute('href')).toBe('/search');

        const info = within(footer).getByRole('navigation', { name: 'Informasi' });
        expect(within(info).getByRole('link', { name: 'Cara belanja' }).getAttribute('href')).toBe('/info/cara-belanja');

        const account = within(footer).getByRole('navigation', { name: 'Akun' });
        expect(within(account).getByRole('link', { name: 'Masuk' }).getAttribute('href')).toBe('/login');
        expect(within(account).getByRole('link', { name: 'Daftar' }).getAttribute('href')).toBe('/register');
        expect(within(account).queryByRole('link', { name: 'Pesanan saya' })).toBeNull();
    });

    it('shows order links to a signed-in customer and stays without info pages', () => {
        show({ url: '/', customer: { name: 'Sari' } });
        const footer = screen.getByRole('contentinfo');

        expect(within(footer).queryByRole('navigation', { name: 'Informasi' })).toBeNull();
        const account = within(footer).getByRole('navigation', { name: 'Akun' });
        expect(within(account).getByRole('link', { name: 'Pesanan saya' }).getAttribute('href')).toBe('/account/orders');
        expect(within(account).queryByRole('link', { name: 'Masuk' })).toBeNull();
    });

    it('states how payment and delivery are handled', () => {
        show({ url: '/' });
        const footer = screen.getByRole('contentinfo');

        expect(within(footer).getByText(/Pembayaran aman via/).textContent).toContain('Xendit');
        expect(within(footer).getByText(/resi otomatis/).textContent).toContain('JNE');
    });
});
