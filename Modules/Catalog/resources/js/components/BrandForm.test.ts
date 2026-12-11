import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import BrandForm from './BrandForm.svelte';

function makeForm(errors: Record<string, string> = {}) {
    return writable({ name: 'Zahra', slug: 'zahra', logo: null as File | null, remove_logo: false, errors, processing: false });
}

describe('brand form', () => {
    afterEach(() => cleanup());

    it('picks a logo file and submits', async () => {
        const form = makeForm();
        const onsubmit = vi.fn();
        render(BrandForm, { props: { form: form as never, submitLabel: 'Simpan brand', onsubmit } });

        const file = new File(['x'], 'logo.png', { type: 'image/png' });
        await fireEvent.change(screen.getByLabelText('Logo (opsional)'), { target: { files: [file] } });
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan brand' }));

        let value: { logo: File | null } | undefined;
        form.subscribe((v) => (value = v))();
        expect(value?.logo).toBe(file);
        expect(onsubmit).toHaveBeenCalledOnce();
    });

    it('shows the current logo with a way to remove it', async () => {
        const form = makeForm();
        render(BrandForm, { props: { form: form as never, submitLabel: 'Simpan', onsubmit: vi.fn(), currentLogo: '/storage/brands/a.webp' } });

        expect(screen.getByRole('img', { name: 'Logo saat ini' }).getAttribute('src')).toBe('/storage/brands/a.webp');
        await fireEvent.click(screen.getByRole('checkbox', { name: 'Hapus logo' }));

        expect(screen.queryByRole('img', { name: 'Logo saat ini' })).toBeNull();
    });

    it('explains a rejected logo next to the field', () => {
        render(BrandForm, { props: { form: makeForm({ logo: 'Jenis file tidak didukung.' }) as never, submitLabel: 'Simpan', onsubmit: vi.fn() } });

        expect(screen.getByText('Jenis file tidak didukung.')).toBeTruthy();
        expect(document.getElementById('logo')?.getAttribute('aria-invalid')).toBe('true');
    });
});
