import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Index from './Index.svelte';

const router = vi.hoisted(() => ({ get: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return {
        Link,
        router,
        page: readable({ url: '/admin/audit', props: { auth: { admin: { name: 'Super', email: 's@x.test', permissions: ['audit.view'] } }, flash: { success: null } } }),
    };
});

const row = {
    id: 1, created_at: '2026-12-11T03:00:00+00:00', actor: 'Budi Gudang', label: 'Barang masuk', event: 'admin.inventory.receive',
    area: 'Stok', subject_type: 'variant', subject_id: '12', subject_url: '/admin/inventory/12', outcome: 'success' as const, ip_address: '127.0.0.1',
    properties: { input: { qty: 20, note: 'Kiriman konveksi' }, status: 302, changes: [{ subject_type: 'variant', subject_id: '12', label: 'GMS-0001-HTM-M', fields: { on_hand: { from: 4, to: 24 } } }] },
};

const props = {
    filters: { admin: null, area: null, outcome: null, from: null, to: null },
    logs: { data: [row, { ...row, id: 2, actor: null, label: 'Masuk', area: 'Akun admin', subject_id: null, subject_url: null, outcome: 'rejected' as const, properties: { input: { email: 'x@y.test', password: '[disembunyikan]' }, errors: ['email'] } }], total: 2, current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null },
    admins: [{ id: 7, name: 'Budi Gudang' }],
    areas: [{ value: 'inventory', label: 'Stok' }],
};

describe('audit log page', () => {
    afterEach(() => {
        cleanup();
        router.get.mockReset();
    });

    it('shows who did what, when in WIB, with the input and a link to the object', () => {
        render(Index, { props });

        expect(screen.getByText('Budi Gudang', { selector: 'td' })).toBeTruthy();
        expect(screen.getAllByText('11 Des 2026, 10.00 WIB').length).toBe(2);
        expect(screen.getByRole('link', { name: 'variant 12' }).getAttribute('href')).toBe('/admin/inventory/12');
        expect(screen.getByText('Kiriman konveksi')).toBeTruthy();
        expect(screen.getByText('Belum masuk')).toBeTruthy();
        expect(screen.getByText('Ditolak', { selector: 'span' })).toBeTruthy();
        expect(screen.getByText('Field: email')).toBeTruthy();
        const change = screen.getByRole('list', { name: 'Perubahan' });
        expect(change.textContent?.replace(/\s+/g, ' ')).toContain('GMS-0001-HTM-M Stok fisik: 4 pcs → 24 pcs');
    });

    it('applies the chosen filters', async () => {
        render(Index, { props });

        await fireEvent.change(screen.getByLabelText('Area'), { target: { value: 'inventory' } });
        await fireEvent.input(screen.getByLabelText('Dari tanggal'), { target: { value: '2026-12-01' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Terapkan' }));

        expect(router.get.mock.calls[0][0]).toBe('/admin/audit?area=inventory&from=2026-12-01');
    });
});
