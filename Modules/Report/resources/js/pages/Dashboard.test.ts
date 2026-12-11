import { cleanup, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Dashboard from './Dashboard.svelte';

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return {
        Link,
        router: {},
        page: readable({ url: '/admin', props: { auth: { admin: { name: 'Budi', email: 'b@x.test', permissions: ['admin.access'] } }, flash: { success: null } } }),
    };
});

const normalize = (text: string | null | undefined) => (text ?? '').replace(/\s+/g, ' ').trim();

describe('dashboard', () => {
    afterEach(() => cleanup());

    it('leads with today’s sales and links to the work that waits', () => {
        render(Dashboard, {
            props: {
                sales: { today: { orders: 2, net: 450000 }, yesterday: { orders: 1, net: 150000 } },
                orders: { to_process: 3, awb_failed: 1, complaints: 0, delivery_failed: 0 },
                stock: { low: 1, out: 1, items: [{ variant_id: 9, product_name: 'Tas Kulit', label: 'Hitam', sku: 'TAS-1', available: 0 }] },
            },
        });

        expect(normalize(screen.getByText(/450\.000/).textContent)).toBe('Rp 450.000');
        expect(screen.getByText(/2 pesanan dibayar/)).toBeTruthy();
        expect(screen.getByRole('link', { name: /Perlu diproses\s*3/ }).getAttribute('href')).toBe('/admin/orders?status=paid');
        expect(screen.getByRole('link', { name: /Resi gagal\s*1/ }).getAttribute('href')).toBe('/admin/orders?status=awb_failed');
        expect(screen.getByRole('link', { name: /Tas Kulit/ }).getAttribute('href')).toBe('/admin/inventory/9');
        expect(screen.getByText('Habis')).toBeTruthy();
    });

    it('greets an admin who sees none of the figures', () => {
        render(Dashboard, { props: { sales: null, orders: null, stock: null } });

        expect(screen.getByText(/Halo, Budi/)).toBeTruthy();
        expect(screen.queryByText('Penjualan hari ini')).toBeNull();
    });
});
