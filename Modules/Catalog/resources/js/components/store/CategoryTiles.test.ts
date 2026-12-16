import { cleanup, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import CategoryTiles from './CategoryTiles.svelte';

vi.mock('@inertiajs/svelte', async () => ({ Link: (await import('@/test/LinkStub.svelte')).default }));

const categories = [
    { name: 'Gamis', slug: 'gamis', image_url: '/storage/products/gamis.webp' },
    { name: 'Kerudung', slug: 'kerudung', image_url: null },
];

describe('category tiles', () => {
    afterEach(cleanup);

    it('links each category by its name over a decorative photo', () => {
        render(CategoryTiles, { props: { categories } });

        const gamis = screen.getByRole('link', { name: 'Gamis' });
        expect(gamis.getAttribute('href')).toBe('/c/gamis');
        // Nama sudah tertulis di kartu, jadi fotonya tidak dibacakan lagi.
        expect(gamis.querySelector('img')?.getAttribute('src')).toBe('/storage/products/gamis.webp');
        expect(gamis.querySelector('img')?.getAttribute('alt')).toBe('');
    });

    it('still shows a category without any product photo', () => {
        render(CategoryTiles, { props: { categories } });

        const kerudung = screen.getByRole('link', { name: 'Kerudung' });
        expect(kerudung.querySelector('img')).toBeNull();
        expect(within(kerudung).getByText('K').getAttribute('aria-hidden')).toBe('true');
    });
});
