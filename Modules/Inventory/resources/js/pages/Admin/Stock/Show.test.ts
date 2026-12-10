import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { signedQty } from '../../../types';
import Show from './Show.svelte';

const { routerPost } = vi.hoisted(() => ({ routerPost: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => ({
    Link: (await import('@/test/LinkStub.svelte')).default,
    router: { post: routerPost },
    page: readable({
        url: '/admin/inventory/7',
        props: { auth: { admin: { name: 'Gudang', email: 'g@example.test', permissions: ['inventory.adjust'] } }, flash: { success: null } },
    }),
}));

const stock = {
    variant_id: 7,
    product_name: 'Gamis Katun',
    label: 'Hitam / M',
    sku: 'GMS-0001-HTM-M',
    image_url: null,
    purchasable: true,
    on_hand: 10,
    reserved: 2,
    available: 8,
    threshold: 3,
    state: 'ok' as const,
};

describe('stock page', () => {
    afterEach(() => {
        cleanup();
        routerPost.mockClear();
    });

    it('previews the difference of a stock count before saving, with the shown stock as the expected value', async () => {
        render(Show, { props: { stock, movements: [] } });

        await fireEvent.input(screen.getByRole('spinbutton', { name: 'Jumlah fisik hasil hitung' }), { target: { value: '7' } });
        expect(screen.getByText('−3')).toBeTruthy();

        await fireEvent.input(screen.getByRole('textbox', { name: 'Alasan' }), { target: { value: 'Opname, 3 cacat' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan hasil hitung' }));

        expect(routerPost).toHaveBeenCalledWith('/admin/inventory/7/adjust', { counted: 7, expected_on_hand: 10, reason: 'Opname, 3 cacat' }, expect.anything());
    });

    it('sends received stock with its note', async () => {
        render(Show, { props: { stock, movements: [] } });

        await fireEvent.input(screen.getByRole('spinbutton', { name: 'Jumlah masuk' }), { target: { value: '24' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Tambah stok' }));

        expect(routerPost).toHaveBeenCalledWith('/admin/inventory/7/receive', { qty: 24, note: '' }, expect.anything());
    });

    it('shows server errors and the ledger history', () => {
        render(Show, {
            props: {
                stock,
                movements: [{ type: 'adjust', type_label: 'Penyesuaian', qty: -1, note: 'Cacat jahit', actor: 'Gudang', created_at: '2026-12-11T04:00:00+00:00' }],
                errors: { counted: 'Stok fisik berubah menjadi 8 sejak halaman dibuka. Periksa lagi lalu simpan ulang.' },
            },
        });

        expect(screen.getByRole('alert').textContent).toContain('berubah menjadi 8');
        expect(screen.getByText('Cacat jahit')).toBeTruthy();
        expect(screen.getByText('−1')).toBeTruthy();
    });
});

it('signs ledger quantities by direction', () => {
    expect(signedQty({ type: 'in', qty: 5 })).toBe('+5');
    expect(signedQty({ type: 'out', qty: 2 })).toBe('−2');
    expect(signedQty({ type: 'reserve', qty: 1 })).toBe('−1');
    expect(signedQty({ type: 'release', qty: 1 })).toBe('+1');
    expect(signedQty({ type: 'adjust', qty: -3 })).toBe('−3');
});
