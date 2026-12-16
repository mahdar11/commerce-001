import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Profile from './Profile.svelte';

const { put } = vi.hoisted(() => ({ put: vi.fn() }));

vi.mock('@inertiajs/svelte', async () => {
    const { readable, writable } = await import('svelte/store');

    return {
        Link: (await import('@/test/LinkStub.svelte')).default,
        page: readable({ url: '/account/profile', props: {} }),
        router: { get: vi.fn() },
        useForm: (data: Record<string, string>) => {
            const form = writable<Record<string, unknown>>({});
            const state: Record<string, unknown> = {
                ...data,
                errors: 'current_password' in data ? { current_password: 'Kata sandi saat ini salah.' } : {},
                processing: false,
                reset: vi.fn(),
                put: (url: string) => put(url, Object.fromEntries(Object.keys(data).map((key) => [key, state[key]]))),
            };
            form.set(state);

            return form;
        },
    };
});

afterEach(() => {
    cleanup();
    put.mockClear();
});

const props = { profile: { name: 'Siti', email: 'siti@example.test', phone: null } };

describe('profile page', () => {
    it('saves the name and phone; the email is read-only', async () => {
        render(Profile, { props });

        expect((screen.getByLabelText('Email') as HTMLInputElement).readOnly).toBe(true);
        await fireEvent.input(screen.getByLabelText('Nama lengkap'), { target: { value: 'Siti Aminah' } });
        await fireEvent.input(screen.getByLabelText(/Nomor HP/), { target: { value: '081298765432' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan profil' }));

        expect(put).toHaveBeenCalledWith('/account/profile', { name: 'Siti Aminah', phone: '081298765432' });
    });

    it('changes the password in its own form and shows why it was refused', async () => {
        render(Profile, { props });

        await fireEvent.input(screen.getByLabelText('Kata sandi saat ini'), { target: { value: 'lama-1234' } });
        await fireEvent.input(screen.getByLabelText('Kata sandi baru'), { target: { value: 'baru-5678' } });
        await fireEvent.input(screen.getByLabelText('Ulangi kata sandi baru'), { target: { value: 'baru-5678' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Ganti kata sandi' }));

        expect(put).toHaveBeenCalledWith('/account/password', { current_password: 'lama-1234', password: 'baru-5678', password_confirmation: 'baru-5678' });
        expect(screen.getByRole('alert').textContent).toBe('Kata sandi saat ini salah.');
    });
});
