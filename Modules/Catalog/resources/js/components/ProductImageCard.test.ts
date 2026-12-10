import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import ProductImageCard from './ProductImageCard.svelte';

const image = { id: 7, url: '/storage/products/1/a.webp', alt: 'Tampak depan', variant_id: null };

function renderCard(position: number, total: number, onmove = vi.fn()) {
    render(ProductImageCard, { props: { image, position, total, variants: [], onmove, busy: false } });

    return onmove;
}

describe('ProductImageCard', () => {
    afterEach(() => cleanup());

    it('marks the first photo as the main photo and cannot move it up', () => {
        renderCard(1, 3);

        expect(screen.getByText('Foto 1 (utama)')).toBeTruthy();
        expect((screen.getByRole('button', { name: 'Naik foto 1' }) as HTMLButtonElement).disabled).toBe(true);
        expect((screen.getByRole('button', { name: 'Turun foto 1' }) as HTMLButtonElement).disabled).toBe(false);
    });

    it('cannot move the last photo down and reports the direction of a move', async () => {
        const onmove = renderCard(3, 3);

        expect((screen.getByRole('button', { name: 'Turun foto 3' }) as HTMLButtonElement).disabled).toBe(true);
        await fireEvent.click(screen.getByRole('button', { name: 'Naik foto 3' }));
        expect(onmove).toHaveBeenCalledWith(-1);
    });

    it('shows the photo with its alt text and keeps Simpan disabled until something changes', () => {
        renderCard(2, 3);

        expect(screen.getByRole('img').getAttribute('alt')).toBe('Tampak depan');
        expect((screen.getByRole('button', { name: 'Simpan foto 2' }) as HTMLButtonElement).disabled).toBe(true);
    });
});
