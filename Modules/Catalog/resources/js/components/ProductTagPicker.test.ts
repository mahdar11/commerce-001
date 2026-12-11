import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import ProductTagPicker from './ProductTagPicker.svelte';

vi.mock('@inertiajs/svelte', async () => ({ Link: (await import('@/test/LinkStub.svelte')).default }));

const tags = [
    { id: 1, name: 'Best Seller' },
    { id: 2, name: 'Lebaran' },
];

describe('product tag picker', () => {
    afterEach(() => cleanup());

    it('checks the chosen tags and reports the new selection', async () => {
        const onchange = vi.fn();
        render(ProductTagPicker, { props: { tags, selected: [2], onchange } });

        expect((screen.getByRole('checkbox', { name: 'Lebaran' }) as HTMLInputElement).checked).toBe(true);
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Best Seller' }));
        expect(onchange).toHaveBeenLastCalledWith([2, 1]);

        await fireEvent.click(screen.getByRole('checkbox', { name: 'Lebaran' }));
        expect(onchange).toHaveBeenLastCalledWith([]);
    });

    it('stops at the limit and points to the tag menu when there are no tags', () => {
        const many = Array.from({ length: 11 }, (_, i) => ({ id: i + 1, name: `Tag ${i + 1}` }));
        render(ProductTagPicker, { props: { tags: many, selected: many.slice(0, 10).map((t) => t.id), onchange: vi.fn() } });

        expect((screen.getByRole('checkbox', { name: 'Tag 11' }) as HTMLInputElement).disabled).toBe(true);
        expect(screen.getByText(/10 dari 10 tag/)).toBeTruthy();
        cleanup();

        render(ProductTagPicker, { props: { tags: [], selected: [], onchange: vi.fn() } });
        expect(screen.getByRole('link', { name: 'menu Tag' }).getAttribute('href')).toBe('/admin/tags');
    });

    it('shows the server error for the tags', () => {
        render(ProductTagPicker, { props: { tags, selected: [], onchange: vi.fn(), error: 'Maksimal 10 tag per produk.' } });

        expect(screen.getByText('Maksimal 10 tag per produk.')).toBeTruthy();
    });
});
