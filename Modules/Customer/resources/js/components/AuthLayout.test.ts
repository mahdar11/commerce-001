import { cleanup, render, screen } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import AuthLayout from './AuthLayout.svelte';

vi.mock('@inertiajs/svelte', async () => ({
    Link: (await import('@/test/LinkStub.svelte')).default,
}));

const children = createRawSnippet(() => ({ render: () => '<form aria-label="Form masuk"></form>' }));

describe('customer auth layout', () => {
    afterEach(cleanup);

    it('frames the form with a heading and a way back to the store', () => {
        render(AuthLayout, { props: { title: 'Masuk', children } });

        expect(screen.getByRole('heading', { level: 1, name: 'Masuk' })).toBeTruthy();
        expect(screen.getByRole('form', { name: 'Form masuk' })).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Velvet Muse' }).getAttribute('href')).toBe('/');
    });

    it('keeps the shopping icons out of the accessibility tree', () => {
        const { container } = render(AuthLayout, { props: { title: 'Masuk', children } });

        const icons = [...container.querySelectorAll('svg')];
        expect(icons.length).toBeGreaterThan(0);
        expect(icons.every((icon) => icon.closest('[aria-hidden="true"]') !== null)).toBe(true);
    });
});
