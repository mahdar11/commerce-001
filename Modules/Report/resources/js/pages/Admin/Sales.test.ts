import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Sales from './Sales.svelte';

const router = vi.hoisted(() => ({ get: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return {
        Link,
        router,
        page: readable({ url: '/admin/reports/sales', props: { auth: { admin: { name: 'Super', email: 's@x.test', permissions: ['reports.view'] } }, flash: { success: null }, errors: {} } }),
    };
});

const normalize = (text: string | null | undefined) => (text ?? '').replace(/\s+/g, ' ').trim();

const props = {
    period: { from: '2026-12-01', to: '2026-12-10' },
    totals: { orders: 2, units: 3, goods: 450000, discount: 20000, net: 430000, shipping: 36000, received: 466000 },
    bucket: 'day' as const,
    series: [{ date: '2026-12-05', orders: 2, net: 430000 }],
    top_products: [{ product_id: 1, name: 'Gamis Katun', units: 3, revenue: 450000 }],
    can_export: true,
};

describe('sales report page', () => {
    afterEach(() => {
        cleanup();
        router.get.mockReset();
    });

    it('shows the totals, the average and the money received', () => {
        render(Sales, { props });

        expect(normalize(screen.getByText('Penjualan', { selector: 'dt' }).nextElementSibling?.textContent)).toBe('Rp 430.000');
        expect(normalize(screen.getByText('Rata-rata per pesanan').nextElementSibling?.textContent)).toBe('Rp 215.000');
        expect(normalize(screen.getByText('Diskon voucher').nextElementSibling?.textContent)).toBe('−Rp 20.000');
        expect(normalize(screen.getByText('Total', { selector: 'dt' }).nextElementSibling?.textContent)).toBe('Rp 466.000');
        expect(screen.getByText('Gamis Katun')).toBeTruthy();
    });

    it('exports the period on screen', () => {
        render(Sales, { props });

        expect(screen.getByRole('link', { name: 'Unduh CSV' }).getAttribute('href')).toBe('/admin/reports/sales/export?from=2026-12-01&to=2026-12-10');
    });

    it('hides the export from admins who may only look', () => {
        render(Sales, { props: { ...props, can_export: false } });

        expect(screen.queryByRole('link', { name: 'Unduh CSV' })).toBeNull();
    });

    it('applies a chosen period', async () => {
        render(Sales, { props });

        await fireEvent.input(screen.getByLabelText('Dari'), { target: { value: '2026-11-01' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Terapkan' }));

        expect(router.get).toHaveBeenCalledWith('/admin/reports/sales', { from: '2026-11-01', to: '2026-12-10' }, expect.anything());
    });
});
