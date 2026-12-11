import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { placeholderCount } from '../types';
import PageForm from './PageForm.svelte';

const makeForm = (body: string) =>
    writable({ title: 'Kebijakan Privasi', slug: 'kebijakan-privasi', body, meta_title: '', meta_description: '', is_published: false, errors: {}, processing: false });

describe('page form', () => {
    afterEach(() => cleanup());

    it('counts the [ISI: …] markers like the server does', () => {
        expect(placeholderCount('a [ISI: nama] b [ISI: alamat]')).toBe(2);
        expect(placeholderCount('selesai')).toBe(0);
    });

    it('warns while placeholders remain and clears once they are filled', async () => {
        render(PageForm, { props: { form: makeForm('Nama: [ISI: nama toko]') as never, submitLabel: 'Simpan', onsubmit: vi.fn() } });
        expect(screen.getByText(/Masih ada 1 bagian bertanda/)).toBeTruthy();

        await fireEvent.input(screen.getByLabelText('Isi (Markdown)'), { target: { value: 'Nama: Toko Fashion' } });

        expect(screen.queryByText(/Masih ada/)).toBeNull();
    });

    it('locks the slug of a required page', () => {
        render(PageForm, { props: { form: makeForm('x') as never, submitLabel: 'Simpan', onsubmit: vi.fn(), slugLocked: true } });

        expect((screen.getByLabelText('Slug') as HTMLInputElement).readOnly).toBe(true);
    });
});
