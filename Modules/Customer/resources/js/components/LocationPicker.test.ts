import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import LocationPicker from './LocationPicker.svelte';

const cicendo = { id: 7, label: 'Cicendo, Kota Bandung, Jawa Barat', postal_code: '40171' };

function mockFetch(data: unknown[]) {
    const fetchMock = vi.fn().mockResolvedValue({ ok: true, json: async () => ({ data }) });
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
}

describe('LocationPicker', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('searches after 3 characters and lets the customer pick a district', async () => {
        const fetchMock = mockFetch([cicendo]);
        const onselect = vi.fn();
        render(LocationPicker, { props: { id: 'loc', label: 'Kecamatan', selected: null, onselect, debounceMs: 0 } });

        const input = screen.getByRole('combobox', { name: 'Kecamatan' });
        await fireEvent.input(input, { target: { value: 'ci' } });
        expect(fetchMock).not.toHaveBeenCalled();

        await fireEvent.input(input, { target: { value: 'cicendo bandung' } });
        const option = await screen.findByRole('option', { name: /Cicendo, Kota Bandung/ });
        expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/locations?q=cicendo%20bandung');
        expect(input.getAttribute('aria-expanded')).toBe('true');

        await fireEvent.mouseDown(option);
        expect(onselect).toHaveBeenCalledWith(cicendo);
        expect(screen.queryByRole('listbox')).toBeNull();
    });

    it('picks the highlighted option with the keyboard', async () => {
        mockFetch([cicendo, { id: 8, label: 'Coblong, Kota Bandung, Jawa Barat', postal_code: null }]);
        const onselect = vi.fn();
        render(LocationPicker, { props: { id: 'loc', label: 'Kecamatan', selected: null, onselect, debounceMs: 0 } });

        const input = screen.getByRole('combobox', { name: 'Kecamatan' });
        await fireEvent.input(input, { target: { value: 'bandung' } });
        await screen.findAllByRole('option');
        await fireEvent.keyDown(input, { key: 'ArrowDown' });
        await fireEvent.keyDown(input, { key: 'Enter' });

        await waitFor(() => expect(onselect).toHaveBeenCalledWith(expect.objectContaining({ id: 8 })));
    });

    it('shows the selected district and the error', () => {
        render(LocationPicker, {
            props: { id: 'loc', label: 'Kecamatan', selected: { id: 7, label: cicendo.label }, error: 'Pilih kecamatan dari daftar.', onselect: vi.fn() },
        });

        expect(screen.getByText(cicendo.label)).toBeTruthy();
        expect(screen.getByRole('alert').textContent).toContain('Pilih kecamatan dari daftar.');
        expect(screen.getByRole('combobox').getAttribute('aria-invalid')).toBe('true');
    });
});
