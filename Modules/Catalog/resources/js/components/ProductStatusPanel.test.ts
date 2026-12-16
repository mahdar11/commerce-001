import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import ProductStatusPanel from './ProductStatusPanel.svelte';

const router = vi.hoisted(() => ({ post: vi.fn() }));
const dialog = vi.hoisted(() => ({ confirmDialog: vi.fn(async () => true) }));
vi.mock('@/lib/dialog', () => dialog);
vi.mock('@inertiajs/svelte', () => ({ router }));

type Status = 'draft' | 'active' | 'archived';

const labels: Record<Status, string> = { draft: 'Draf', active: 'Aktif', archived: 'Nonaktif' };

function renderPanel(status: Status, missing: string[] = [], error?: string) {
    render(ProductStatusPanel, {
        props: {
            productId: 9,
            status,
            statusLabel: labels[status],
            activation: { can_activate: status !== 'active', can_deactivate: status === 'active', missing },
            error,
        },
    });
}

describe('ProductStatusPanel', () => {
    afterEach(() => {
        cleanup();
        router.post.mockReset();
        dialog.confirmDialog.mockReset();
    });

    it('activates a complete draft', async () => {
        renderPanel('draft');

        await fireEvent.click(screen.getByRole('button', { name: 'Aktifkan produk' }));

        expect(router.post).toHaveBeenCalledWith('/admin/products/9/activate', {}, expect.objectContaining({ preserveScroll: true }));
        expect(screen.queryByRole('button', { name: 'Nonaktifkan produk' })).toBeNull();
    });

    it('lists what a draft still needs and keeps the button disabled', () => {
        renderPanel('draft', ['Minimal 1 foto']);

        expect(screen.getByText('Minimal 1 foto')).toBeTruthy();
        expect((screen.getByRole('button', { name: 'Aktifkan produk' }) as HTMLButtonElement).disabled).toBe(true);
    });

    it('deactivates an active product after confirmation', async () => {
        dialog.confirmDialog.mockResolvedValue(true);
        renderPanel('active');

        expect(screen.queryByRole('button', { name: /Aktifkan/ })).toBeNull();
        await fireEvent.click(screen.getByRole('button', { name: 'Nonaktifkan produk' }));

        expect(dialog.confirmDialog).toHaveBeenCalledWith(expect.objectContaining({ title: 'Nonaktifkan produk ini?', danger: true }));
        expect(router.post).toHaveBeenCalledWith('/admin/products/9/deactivate', {}, expect.objectContaining({ preserveScroll: true }));
    });

    it('keeps the product active when the confirmation is cancelled', async () => {
        dialog.confirmDialog.mockResolvedValue(false);
        renderPanel('active');

        await fireEvent.click(screen.getByRole('button', { name: 'Nonaktifkan produk' }));

        expect(router.post).not.toHaveBeenCalled();
    });

    it('offers to sell an inactive product again', async () => {
        renderPanel('archived');

        expect(screen.getByText(/tidak tampil di toko/)).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Aktifkan lagi' }));

        expect(router.post).toHaveBeenCalledWith('/admin/products/9/activate', {}, expect.objectContaining({ preserveScroll: true }));
    });

    it('shows the error from the server', () => {
        renderPanel('archived', [], 'Status produk tidak bisa berubah.');

        expect(screen.getByRole('alert').textContent).toContain('Status produk tidak bisa berubah.');
    });
});
