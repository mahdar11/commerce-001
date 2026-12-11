import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import TagForm from './TagForm.svelte';

function makeForm(errors: Record<string, string> = {}) {
    return writable({ name: 'Lebaran', slug: '', show_badge: false, home_position: '' as number | string, errors, processing: false });
}

describe('tag form', () => {
    afterEach(() => cleanup());

    it('turns the card badge on and submits', async () => {
        const form = makeForm();
        const onsubmit = vi.fn();
        render(TagForm, { props: { form: form as never, submitLabel: 'Simpan tag', onsubmit } });

        await fireEvent.click(screen.getByRole('checkbox', { name: /Tampilkan sebagai label di kartu produk/ }));
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan tag' }));

        let value: { show_badge: boolean } | undefined;
        form.subscribe((v) => (value = v))();
        expect(value?.show_badge).toBe(true);
        expect(onsubmit).toHaveBeenCalledOnce();
    });

    it('shows validation errors next to the fields', () => {
        render(TagForm, { props: { form: makeForm({ name: 'Nama tag sudah dipakai.' }) as never, submitLabel: 'Simpan', onsubmit: vi.fn() } });

        expect(screen.getByText('Nama tag sudah dipakai.')).toBeTruthy();
        expect(screen.getByLabelText(/Nama tag/).getAttribute('aria-invalid')).toBe('true');
    });

    it('places the tag on the home page with a shelf position', async () => {
        const form = makeForm();
        render(TagForm, { props: { form: form as never, submitLabel: 'Simpan', onsubmit: vi.fn() } });

        await fireEvent.input(screen.getByLabelText(/Urutan rak di beranda/), { target: { value: '2' } });

        let value: { home_position: number | string } | undefined;
        form.subscribe((v) => (value = v))();
        expect(value?.home_position).toBe('2');
    });
});
