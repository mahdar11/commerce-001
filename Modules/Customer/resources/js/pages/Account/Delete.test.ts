import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Delete from './Delete.svelte';
import DeleteConfirm from './DeleteConfirm.svelte';
import DeletionPending from './DeletionPending.svelte';

const { post, destroy } = vi.hoisted(() => ({ post: vi.fn(), destroy: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => {
    const { readable } = await import('svelte/store');

    return {
        Link: (await import('@/test/LinkStub.svelte')).default,
        page: readable({ url: '/account/delete', props: { errors: {}, flash: {} } }),
        router: { post, delete: destroy },
    };
});

const blocker = 'Masih ada 1 pesanan yang belum selesai.';

afterEach(() => {
    cleanup();
    post.mockClear();
    destroy.mockClear();
});

describe('delete account page', () => {
    it('says what is removed and kept, and asks for an email link', async () => {
        render(Delete, { props: { email: 'siti@example.test', blockers: [] } });

        expect(screen.getByText(/alamat, wishlist, dan keranjang/)).toBeTruthy();
        expect(screen.getByText(/3 hari untuk masuk lagi dan membatalkan/)).toBeTruthy();
        expect(screen.getByText(/tetap kami simpan 10 tahun/)).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Kirim link ke siti@example.test' }));

        expect(post).toHaveBeenCalledWith('/account/delete', {}, expect.anything());
    });

    it('gives the reason instead of the button while the account cannot be deleted', () => {
        render(Delete, { props: { email: 'siti@example.test', blockers: [blocker] } });

        expect(screen.getByText(blocker)).toBeTruthy();
        expect(screen.queryByRole('button')).toBeNull();
        expect(screen.getByRole('link', { name: 'Lihat pesanan saya' }).getAttribute('href')).toBe('/account/orders');
    });
});

describe('last confirmation from the email', () => {
    it('deletes with the signed link, or goes back', async () => {
        render(DeleteConfirm, { props: { email: 'siti@example.test', blockers: [], action: '/account/delete/01abc/hash?signature=x' } });

        expect(screen.getByRole('link', { name: 'Batal' }).getAttribute('href')).toBe('/account');
        await fireEvent.click(screen.getByRole('button', { name: 'Ya, hapus akun saya' }));

        expect(destroy).toHaveBeenCalledWith('/account/delete/01abc/hash?signature=x', expect.anything());
    });

    it('hides the button when an order came in after the link was sent', () => {
        render(DeleteConfirm, { props: { email: 'siti@example.test', blockers: [blocker], action: '/x' } });

        expect(screen.getByText(blocker)).toBeTruthy();
        expect(screen.queryByRole('button')).toBeNull();
    });
});

describe('account waiting to be deleted', () => {
    it('says when it is deleted, and offers to cancel or sign out', async () => {
        render(DeletionPending, { props: { email: 'siti@example.test', scheduled_at: '2026-12-13T03:00:00+00:00' } });

        expect(screen.getByText('13 Des 2026, 10.00 WIB')).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Batalkan penghapusan' }));
        expect(post).toHaveBeenCalledWith('/account/deletion/cancel', {}, expect.anything());
        await fireEvent.click(screen.getByRole('button', { name: 'Keluar' }));
        expect(post).toHaveBeenCalledWith('/logout');
    });
});
