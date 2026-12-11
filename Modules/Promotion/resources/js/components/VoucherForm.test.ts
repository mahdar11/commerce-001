import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { get, writable } from 'svelte/store';
import { afterEach, describe, expect, it, vi } from 'vitest';
import VoucherForm from './VoucherForm.svelte';

function makeForm(override: Record<string, unknown> = {}) {
    return writable({
        code: '', type: 'fixed', value: '', max_discount: '', min_subtotal: '', quota: '', per_customer_limit: '1', starts_at: '', ends_at: '',
        category_ids: [] as number[], for_resellers: false, is_active: true, errors: {}, processing: false, ...override,
    });
}

const categories = [{ id: 1, label: 'Busana Muslim' }, { id: 2, label: '— Mukena' }];

describe('voucher form', () => {
    afterEach(() => cleanup());

    it('fills in a voucher and submits', async () => {
        const form = makeForm();
        const onsubmit = vi.fn();
        render(VoucherForm, { props: { form: form as never, categories, submitLabel: 'Simpan voucher', onsubmit } });

        await fireEvent.input(screen.getByLabelText(/Kode voucher/), { target: { value: 'lebaran27' } });
        await fireEvent.input(screen.getByLabelText(/Besar potongan/), { target: { value: '20000' } });
        await fireEvent.click(screen.getByRole('checkbox', { name: /Mukena/ }));
        await fireEvent.click(screen.getByRole('checkbox', { name: /Berlaku juga untuk reseller/ }));
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan voucher' }));

        expect(get(form)).toMatchObject({ code: 'LEBARAN27', value: '20000', category_ids: [2], for_resellers: true });
        expect(onsubmit).toHaveBeenCalledOnce();
    });

    it('offers a maximum discount only for percentages', async () => {
        const form = makeForm();
        render(VoucherForm, { props: { form: form as never, categories, submitLabel: 'Simpan', onsubmit: vi.fn() } });

        expect(screen.queryByLabelText(/Potongan paling banyak/)).toBeNull();
        await fireEvent.change(screen.getByLabelText('Jenis potongan'), { target: { value: 'percent' } });

        expect(screen.getByLabelText(/Potongan paling banyak/)).toBeTruthy();
        expect(screen.getByLabelText('Besar potongan (%)')).toBeTruthy();
    });

    it('shows how often the voucher was used, and errors next to their field', () => {
        const form = makeForm({ errors: { quota: 'Voucher ini sudah dipakai 3 kali.', category_ids: 'Ada kategori yang sudah tidak ada.' } });
        render(VoucherForm, { props: { form: form as never, categories, submitLabel: 'Simpan', onsubmit: vi.fn(), usedCount: 3 } });

        expect(screen.getByText(/Sudah dipakai 3 kali/)).toBeTruthy();
        expect(screen.getByText('Voucher ini sudah dipakai 3 kali.')).toBeTruthy();
        expect(screen.getByText('Ada kategori yang sudah tidak ada.')).toBeTruthy();
    });
});
