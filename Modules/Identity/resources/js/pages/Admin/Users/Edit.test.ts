import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { readable, writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Edit from './Edit.svelte';

const inertia = vi.hoisted(() => ({ post: vi.fn(), put: vi.fn() }));
const dialog = vi.hoisted(() => ({ confirmDialog: vi.fn(async () => true), reasonDialog: vi.fn(async () => null) }));
vi.mock('@/lib/dialog', () => dialog);

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');

    return {
        Link,
        router: { post: inertia.post },
        page: readable({ url: '/admin/users/2/edit', props: { auth: { admin: { name: 'Ani', email: 'a@x.test', permissions: ['users.manage'] } }, flash: { success: null }, errors: {} } }),
        useForm: (data: object) => writable({ ...data, errors: {}, processing: false, put: inertia.put }),
    };
});

const roles = [
    { value: 'super-admin', label: 'Super Admin', summary: 'Semua menu.' },
    { value: 'order-admin', label: 'Admin Order/CS', summary: 'Pesanan.' },
];
const rina = { id: 2, name: 'Rina', email: 'rina@example.test', role: 'order-admin', is_active: true, has_two_factor: true, is_self: false };

describe('edit admin account', () => {
    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
        inertia.post.mockReset();
    });

    it('deactivates only after confirmation', async () => {
        dialog.confirmDialog.mockResolvedValueOnce(false).mockResolvedValueOnce(true);
        render(Edit, { props: { user: rina, roles } });

        await fireEvent.click(screen.getByRole('button', { name: 'Nonaktifkan akun' }));
        await vi.waitFor(() => expect(dialog.confirmDialog).toHaveBeenCalledTimes(1));
        expect(inertia.post).not.toHaveBeenCalled();
        expect(dialog.confirmDialog).toHaveBeenCalledWith(expect.objectContaining({ title: 'Nonaktifkan akun Rina?', confirmText: 'Nonaktifkan akun', danger: true }));

        await fireEvent.click(screen.getByRole('button', { name: 'Nonaktifkan akun' }));
        await vi.waitFor(() => expect(inertia.post).toHaveBeenCalled());
        expect(inertia.post.mock.calls[0][0]).toBe('/admin/users/2/deactivate');
    });

    it('offers reactivation for a closed account, and no password link', () => {
        render(Edit, { props: { user: { ...rina, is_active: false }, roles } });

        expect(screen.getByRole('button', { name: 'Aktifkan lagi' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Kirim link kata sandi' })).toBeNull();
    });

    it('keeps the role and access of your own account locked', () => {
        render(Edit, { props: { user: { ...rina, is_self: true }, roles } });

        expect((screen.getByRole('group', { name: 'Peran' }) as HTMLFieldSetElement).disabled).toBe(true);
        expect(screen.queryByRole('button', { name: 'Nonaktifkan akun' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'Reset 2FA' })).toBeNull();
    });

    it('shows the current role', () => {
        render(Edit, { props: { user: rina, roles } });

        expect((screen.getByRole('radio', { name: /Admin Order\/CS/ }) as HTMLInputElement).checked).toBe(true);
    });
});
