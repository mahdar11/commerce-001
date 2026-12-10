import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import StoreLayout from './StoreLayout.svelte';

const { routerGet } = vi.hoisted(() => ({ routerGet: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => ({
    Link: (await import('@/test/LinkStub.svelte')).default,
    router: { get: routerGet },
    page: readable({
        url: '/c/gamis?size=M',
        props: {
            auth: { customer: null },
            store: { categories: [{ name: 'Wanita', slug: 'wanita', children: [{ name: 'Gamis', slug: 'gamis' }] }, { name: 'Pria', slug: 'pria', children: [] }] },
        },
    }),
}));

const children = createRawSnippet(() => ({ render: () => '<p>isi</p>' }));

describe('store layout', () => {
    afterEach(() => {
        cleanup();
        routerGet.mockClear();
    });

    it('lists the categories and marks the parent of the open subcategory', () => {
        render(StoreLayout, { props: { children } });

        const nav = screen.getByRole('navigation', { name: 'Kategori' });
        expect(nav.querySelector('a[href="/c/wanita"]')?.getAttribute('aria-current')).toBe('true');
        expect(nav.querySelector('a[href="/c/pria"]')?.getAttribute('aria-current')).toBeNull();
    });

    it('searches from the header', async () => {
        render(StoreLayout, { props: { children } });

        const box = screen.getByRole('searchbox', { name: 'Cari produk' });
        await fireEvent.input(box, { target: { value: '  gamis hitam ' } });
        await fireEvent.submit(box.closest('form') as HTMLFormElement);

        expect(routerGet).toHaveBeenCalledWith('/search?q=gamis%20hitam');
    });
});
