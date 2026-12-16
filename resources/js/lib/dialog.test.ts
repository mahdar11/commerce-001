import { screen, waitFor, within } from '@testing-library/dom';
import { afterAll, afterEach, beforeAll, describe, expect, it } from 'vitest';
import { confirmDialog, reasonDialog } from './dialog';

/*
 * Tiga hal yang ada di browser tetapi tidak di jsdom, dipakai SweetAlert2:
 * - matchMedia: menyesuaikan ikon dengan tema sistem
 * - innerText: judul dan teks diisi lewat innerText (aman, selalu teks)
 * - ukuran elemen: tombol hanya difokuskan bila terlihat (offsetWidth > 0)
 */
const original = {
    innerText: Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'innerText'),
    offsetWidth: Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'offsetWidth'),
};

beforeAll(() => {
    window.matchMedia ??= (query: string) => ({
        matches: false, media: query, onchange: null,
        addEventListener: () => {}, removeEventListener: () => {}, addListener: () => {}, removeListener: () => {}, dispatchEvent: () => false,
    });
    Object.defineProperty(HTMLElement.prototype, 'innerText', {
        configurable: true,
        get(this: HTMLElement) { return this.textContent; },
        set(this: HTMLElement, value: string) { this.textContent = value; },
    });
    Object.defineProperty(HTMLElement.prototype, 'offsetWidth', {
        configurable: true,
        get(this: HTMLElement) { return this.style.display === 'none' ? 0 : 1; },
    });
});

afterAll(() => {
    for (const [name, descriptor] of Object.entries(original)) {
        if (descriptor) {
            Object.defineProperty(HTMLElement.prototype, name, descriptor);
        } else {
            delete (HTMLElement.prototype as unknown as Record<string, unknown>)[name];
        }
    }
});

/** Menunggu dialog terbuka dan isinya sudah terisi. */
async function openDialog(): Promise<HTMLElement> {
    return waitFor(() => {
        const dialog = screen.getByRole('dialog');
        within(dialog).getByRole('heading');

        return dialog;
    });
}

describe('confirmation dialog', () => {
    afterEach(async () => {
        document.body.innerHTML = '';
    });

    it('shows a Lucide icon', async () => {
        void confirmDialog({ title: 'Hapus alamat?', confirmText: 'Hapus alamat', danger: true });

        expect((await openDialog()).querySelector('.swal2-icon svg.lucide-triangle-alert')).toBeTruthy();
    });

    it('resolves true only when the specific action button is pressed', async () => {
        const answer = confirmDialog({ title: 'Hapus voucher HEMAT10?', text: 'Pesanan yang sudah memakainya tidak berubah.', confirmText: 'Hapus voucher', danger: true });
        const dialog = await openDialog();

        expect(dialog.getAttribute('aria-modal')).toBe('true');
        expect(within(dialog).getByRole('heading', { name: 'Hapus voucher HEMAT10?' })).toBeTruthy();
        expect(within(dialog).getByText('Pesanan yang sudah memakainya tidak berubah.')).toBeTruthy();
        within(dialog).getByRole('button', { name: 'Hapus voucher' }).click();

        await expect(answer).resolves.toBe(true);
    });

    it('resolves false on cancel, and a destructive dialog focuses the safe choice first', async () => {
        const answer = confirmDialog({ title: 'Hapus alamat Rumah?', confirmText: 'Hapus alamat', danger: true });
        const dialog = await openDialog();

        const cancel = within(dialog).getByRole('button', { name: 'Batal' });
        await waitFor(() => expect(document.activeElement).toBe(cancel));
        cancel.click();

        await expect(answer).resolves.toBe(false);
    });

    it('shows names from the database as plain text, never as HTML', async () => {
        const name = '<img src=x onerror="alert(1)">Gamis';
        const answer = confirmDialog({ title: `Hapus ${name}?`, text: name, confirmText: 'Hapus' });
        const dialog = await openDialog();

        // swal2-image selalu ada di template (tersembunyi); yang tidak boleh ada adalah elemen dari teks.
        expect(dialog.querySelector('img:not(.swal2-image), [onerror]')).toBeNull();
        expect(within(dialog).getByRole('heading').textContent).toBe(`Hapus ${name}?`);
        within(dialog).getByRole('button', { name: 'Batal' }).click();
        await answer;
    });
});

describe('reason dialog', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('requires a reason, then resolves the trimmed text', async () => {
        const answer = reasonDialog({ title: 'Tolak pengajuan Toko Sari?', label: 'Alasan menolak (dikirim ke pembeli)', confirmText: 'Tolak pengajuan', danger: true });
        const dialog = await openDialog();
        const field = within(dialog).getByRole('textbox', { name: 'Alasan menolak (dikirim ke pembeli)' }) as HTMLTextAreaElement;
        expect(field.maxLength).toBe(255);

        within(dialog).getByRole('button', { name: 'Tolak pengajuan' }).click();
        expect((await within(dialog).findByText('Isi alasannya dulu.')).textContent).toBe('Isi alasannya dulu.');

        field.value = '  Toko belum aktif  ';
        within(dialog).getByRole('button', { name: 'Tolak pengajuan' }).click();

        await expect(answer).resolves.toBe('Toko belum aktif');
    });

    it('resolves null when cancelled', async () => {
        const answer = reasonDialog({ title: 'Cabut status reseller?', label: 'Alasan mencabut', confirmText: 'Cabut status' });
        within(await openDialog()).getByRole('button', { name: 'Batal' }).click();

        await expect(answer).resolves.toBeNull();
    });
});
