import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import VariantRow from './VariantRow.svelte';

const router = vi.hoisted(() => ({ delete: vi.fn() }));
const dialog = vi.hoisted(() => ({ confirmDialog: vi.fn(async () => true) }));
vi.mock('@/lib/dialog', () => dialog);
vi.mock('@inertiajs/svelte', async (importOriginal) => ({ ...(await importOriginal<object>()), router }));

const variant = { id: 41, sku: 'JK-0001-HTM-M', label: 'Hitam / M', price: 170000, compare_at_price: null, weight_g: 481, status: 'active' as const };

function renderRow(canDelete: boolean) {
    // VariantRow adalah <tr>, jadi dirender di dalam tabel agar DOM-nya valid.
    const table = document.createElement('table');
    const tbody = table.appendChild(document.createElement('tbody'));
    document.body.appendChild(table);

    render(VariantRow, { target: tbody, props: { variant, canEditPrice: true, canDelete } });
}

describe('VariantRow', () => {
    afterEach(() => {
        cleanup();
        document.body.innerHTML = '';
        router.delete.mockReset();
        dialog.confirmDialog.mockReset();
    });

    it('offers no delete button once the product is no longer a draft', () => {
        renderRow(false);

        expect(screen.queryByRole('button', { name: /Hapus/ })).toBeNull();
    });

    it('deletes the variant of a draft product after confirmation', async () => {
        dialog.confirmDialog.mockResolvedValue(true);
        renderRow(true);

        await fireEvent.click(screen.getByRole('button', { name: 'Hapus JK-0001-HTM-M' }));

        expect(dialog.confirmDialog).toHaveBeenCalledWith(expect.objectContaining({ title: 'Hapus varian JK-0001-HTM-M?', danger: true }));
        expect(router.delete).toHaveBeenCalledWith('/admin/variants/41', expect.objectContaining({ preserveScroll: true }));
    });

    it('keeps the variant when the confirmation is cancelled', async () => {
        dialog.confirmDialog.mockResolvedValue(false);
        renderRow(true);

        await fireEvent.click(screen.getByRole('button', { name: 'Hapus JK-0001-HTM-M' }));

        expect(router.delete).not.toHaveBeenCalled();
    });
});
