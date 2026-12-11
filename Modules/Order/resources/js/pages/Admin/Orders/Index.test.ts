import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Index from './Index.svelte';

const labels = vi.hoisted(() => ({ printLabels: vi.fn() }));
vi.mock('../../../lib/labels', () => labels);

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return {
        Link,
        router: { get: vi.fn() },
        page: readable({ url: '/admin/orders', props: { auth: { admin: { name: 'Admin', email: 'a@x.test', permissions: ['orders.view', 'shipping.label'] } }, flash: { success: null } } }),
    };
});

function row(ulid: string, labelReady: boolean) {
    return {
        ulid, number: `INV/${ulid}`, created_at: '2026-12-10T03:00:00+00:00', status: 'processing', status_label: 'Diproses',
        recipient: 'Siti', grand_total: 162000, item_count: 1, awb_number: labelReady ? `AWB${ulid}` : null, awb_failed: false, complaint_open: false, label_ready: labelReady,
    };
}

const props = {
    filters: { status: 'processing', q: '' },
    orders: { data: [row('01a', true), row('01b', false), row('01c', true)], total: 3, current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null },
    counts: {},
    can_print_labels: true,
};

describe('admin order list: bulk labels', () => {
    afterEach(() => {
        cleanup();
        labels.printLabels.mockReset();
    });

    it('lets the admin pick only orders whose AWB is ready, then prints them together', async () => {
        labels.printLabels.mockResolvedValue(null);
        render(Index, { props });

        expect(screen.queryByRole('checkbox', { name: /INV\/01b/ })).toBeNull();
        const button = screen.getByRole('button', { name: /Cetak label terpilih/ }) as HTMLButtonElement;
        expect(button.disabled).toBe(true);

        await fireEvent.click(screen.getByRole('checkbox', { name: /Pilih semua/ }));

        expect(button.textContent).toContain('(2)');
        await fireEvent.click(button);
        expect(labels.printLabels).toHaveBeenCalledWith(['01a', '01c']);
    });

    it('shows why the labels could not be printed', async () => {
        labels.printLabels.mockResolvedValue('Label belum bisa dicetak untuk INV/01a.');
        render(Index, { props });

        await fireEvent.click(screen.getByRole('checkbox', { name: 'Pilih INV/01a untuk cetak label' }));
        await fireEvent.click(screen.getByRole('button', { name: /Cetak label terpilih/ }));

        expect((await screen.findByRole('alert')).textContent).toBe('Label belum bisa dicetak untuk INV/01a.');
    });

    it('hides label printing from admins without the permission', () => {
        render(Index, { props: { ...props, can_print_labels: false } });

        expect(screen.queryByRole('checkbox')).toBeNull();
        expect(screen.queryByRole('button', { name: /Cetak label/ })).toBeNull();
    });

    it('offers the archive of deleted accounts only to admins who may see it', () => {
        render(Index, { props });
        expect(screen.queryByRole('link', { name: 'Arsip' })).toBeNull();
        cleanup();

        render(Index, { props: { ...props, can_view_archive: true } });
        expect(screen.getByRole('link', { name: 'Arsip' }).getAttribute('href')).toBe('/admin/orders?status=archived');
    });
});
