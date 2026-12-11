import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import LegalConsent from './LegalConsent.svelte';

const state = vi.hoisted(() => ({ pages: [] as { slug: string; title: string }[] }));

vi.mock('@inertiajs/svelte', async () => {
    const { default: Link } = await import('@/test/LinkStub.svelte');
    const { readable } = await import('svelte/store');

    return { Link, page: readable({ url: '/register', props: { get store() { return { categories: [], pages: state.pages }; } } }) };
});

describe('legal consent on sign-up', () => {
    afterEach(() => cleanup());

    it('links the published terms and privacy policy', () => {
        state.pages = [{ slug: 'kebijakan-privasi', title: 'Kebijakan Privasi' }, { slug: 'syarat-ketentuan', title: 'Syarat & Ketentuan' }];
        render(LegalConsent);

        expect(screen.getByRole('link', { name: 'Syarat & Ketentuan' }).getAttribute('href')).toBe('/info/syarat-ketentuan');
        expect(screen.getByRole('link', { name: 'Kebijakan Privasi' }).getAttribute('href')).toBe('/info/kebijakan-privasi');
    });

    it('says nothing while neither page is published', () => {
        state.pages = [{ slug: 'faq', title: 'FAQ' }];
        render(LegalConsent);

        expect(screen.queryByText(/Dengan mendaftar/)).toBeNull();
    });
});
