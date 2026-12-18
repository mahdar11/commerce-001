import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import AddressForm from './AddressForm.svelte';

const { post } = vi.hoisted(() => ({ post: vi.fn() }));

// Seperti @inertiajs/svelte asli: post/put ada di nilai store ($form), bukan di objek store.
vi.mock('@inertiajs/svelte', async () => {
    const { writable } = await import('svelte/store');

    return {
        useForm: (data: Record<string, unknown>) => {
            const form = writable<Record<string, unknown>>({});
            const state: Record<string, unknown> = {
                ...data,
                errors: {},
                processing: false,
                post: (url: string) => post(url, Object.fromEntries(Object.keys(data).map((key) => [key, state[key]]))),
            };
            form.set(state);

            return form;
        },
    };
});

afterEach(() => {
    cleanup();
    post.mockClear();
});

const initial = { label: 'Rumah', recipient_name: '', phone: '', address_line: '', shipping_location_id: null, postal_code: '', is_default: false };

describe('address form', () => {
    it('hands the page a form it can submit', async () => {
        render(AddressForm, {
            props: { initial, locationLabel: null, submitLabel: 'Simpan alamat', onsubmit: (form) => form.post('/account/addresses') },
        });

        await fireEvent.input(screen.getByLabelText('Nama penerima'), { target: { value: 'Siti' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Simpan alamat' }));

        expect(post).toHaveBeenCalledWith('/account/addresses', expect.objectContaining({ label: 'Rumah', recipient_name: 'Siti' }));
    });
});
