import { cleanup, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import ErrorPage from './Error.svelte';

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    // Halaman error bisa tampil tanpa data bersama apa pun.
    return { Link, page: readable({ url: '/tidak-ada', props: {} }), router: { get: vi.fn() } };
});

const notFound = { status: 404, title: 'Halaman tidak ditemukan', message: 'Alamatnya mungkin salah ketik.', bare: false, links: [{ label: 'Ke beranda', href: '/' }] };

describe('error page', () => {
    afterEach(() => cleanup());

    it('keeps the shop search at hand on a missing page', () => {
        render(ErrorPage, { props: notFound });

        expect(screen.getByRole('heading', { name: 'Halaman tidak ditemukan' })).toBeTruthy();
        expect(screen.getByLabelText('Cari produk')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Ke beranda' }).getAttribute('href')).toBe('/');
    });

    it('drops the shop menu when the shop itself is in trouble', () => {
        render(ErrorPage, { props: { ...notFound, status: 500, title: 'Ada gangguan di toko', bare: true } });

        expect(screen.getByRole('heading', { name: 'Ada gangguan di toko' })).toBeTruthy();
        expect(screen.queryByLabelText('Cari produk')).toBeNull();
    });
});
