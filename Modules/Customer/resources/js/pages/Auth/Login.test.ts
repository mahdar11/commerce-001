import { cleanup, render, screen } from '@testing-library/svelte';
import { writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Login from './Login.svelte';

const page = vi.hoisted(() => ({ store: null as unknown as ReturnType<typeof writable> }));

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');
    const { writable: makeStore } = await import('svelte/store');
    page.store = makeStore({ url: '/login', props: { errors: {} } });
    const form = makeStore({ email: '', password: '', remember: false, errors: {}, processing: false, post: vi.fn(), reset: vi.fn() });

    return { Link, page: page.store, useForm: () => form };
});

describe('login page', () => {
    afterEach(() => {
        cleanup();
        page.store.set({ url: '/login', props: { errors: {} } });
    });

    it('offers Google as a plain link to the OAuth start when it is set up', () => {
        render(Login, { props: { google_login: true } });

        const link = screen.getByRole('link', { name: 'Masuk dengan Google' });
        expect(link.getAttribute('href')).toBe('/auth/google');
    });

    it('hides Google when the shop has no Google credentials', () => {
        render(Login, { props: { google_login: false } });

        expect(screen.queryByRole('link', { name: 'Masuk dengan Google' })).toBeNull();
    });

    it('says why the Google attempt failed', () => {
        page.store.set({ url: '/login', props: { errors: { google: 'Login Google dibatalkan.' } } });
        render(Login, { props: { google_login: true } });

        expect(screen.getByRole('alert').textContent?.trim()).toBe('Login Google dibatalkan.');
    });
});
