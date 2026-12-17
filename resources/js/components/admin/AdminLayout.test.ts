import { cleanup, render, screen } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import AdminLayout from './AdminLayout.svelte';

const admin = vi.hoisted(() => ({ name: 'Ani', permissions: [] as string[] }));

vi.mock('@inertiajs/svelte', async (original) => {
    const { readable } = await import('svelte/store');

    return { ...(await original<object>()), page: readable({ url: '/admin', props: { auth: { admin } } }) };
});

function open(...permissions: string[]) {
    admin.permissions = permissions;
    render(AdminLayout, { title: 'Dasbor', children: createRawSnippet(() => ({ render: () => '<p>Isi</p>' })) });
}

describe('AdminLayout', () => {
    afterEach(cleanup);

    it('links the queue dashboard in a new tab, as it is not an Inertia page', () => {
        open('admin.access', 'settings.integrations');

        const link = screen.getByRole('link', { name: /Antrean/ });
        expect(link.getAttribute('href')).toBe('/admin/horizon');
        expect(link.getAttribute('target')).toBe('_blank');
    });

    it('hides the queue dashboard from other roles', () => {
        open('admin.access');

        expect(screen.getByRole('link', { name: 'Dasbor' })).toBeTruthy();
        expect(screen.queryByRole('link', { name: /Antrean/ })).toBeNull();
    });
});
