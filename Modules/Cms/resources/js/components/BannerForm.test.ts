import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { get, writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import BannerForm from './BannerForm.svelte';

function makeForm(errors: Record<string, string> = {}) {
    return writable({
        title: '', link_url: '', image: null as File | null, starts_at: '', ends_at: '', sort_order: '0', is_active: true, errors, processing: false,
    });
}

describe('banner form', () => {
    afterEach(() => cleanup());

    it('fills in the banner and submits', async () => {
        const form = makeForm();
        const onsubmit = vi.fn();
        render(BannerForm, { props: { form: form as never, submitLabel: 'Simpan banner', onsubmit } });

        const file = new File(['x'], 'banner.jpg', { type: 'image/jpeg' });
        await fireEvent.change(screen.getByLabelText('Gambar'), { target: { files: [file] } });
        await fireEvent.input(screen.getByLabelText('Mulai tayang (WIB)'), { target: { value: '2026-12-20T08:00' } });
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Aktif' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan banner' }));

        expect(get(form)).toMatchObject({ image: file, starts_at: '2026-12-20T08:00', is_active: false });
        expect(onsubmit).toHaveBeenCalledOnce();
    });

    it('shows the current image until a new one is picked', async () => {
        const form = makeForm();
        render(BannerForm, { props: { form: form as never, submitLabel: 'Simpan', onsubmit: vi.fn(), currentImage: '/storage/banners/a.webp' } });

        expect(screen.getByRole('img', { name: 'Gambar saat ini' }).getAttribute('src')).toBe('/storage/banners/a.webp');
        await fireEvent.change(screen.getByLabelText('Gambar'), { target: { files: [new File(['x'], 'b.png', { type: 'image/png' })] } });

        expect(screen.queryByRole('img', { name: 'Gambar saat ini' })).toBeNull();
    });

    it('shows errors next to the image and the schedule', () => {
        const errors = { image: 'Pilih gambar banner.', ends_at: 'Waktu selesai harus setelah waktu mulai.' };
        render(BannerForm, { props: { form: makeForm(errors) as never, submitLabel: 'Simpan', onsubmit: vi.fn() } });

        expect(screen.getByText(errors.image)).toBeTruthy();
        expect(screen.getByLabelText('Gambar').getAttribute('aria-invalid')).toBe('true');
        expect(screen.getByText(errors.ends_at)).toBeTruthy();
        expect(screen.getByLabelText('Selesai tayang (WIB)').getAttribute('aria-invalid')).toBe('true');
    });
});
