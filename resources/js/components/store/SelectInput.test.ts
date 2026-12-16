import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import SelectInput from './SelectInput.svelte';

const children = createRawSnippet(() => ({ render: () => '<option value="price_asc">Harga terendah</option>' }));

describe('store select', () => {
    afterEach(cleanup);

    it('draws the Lucide arrow instead of the one from the browser', () => {
        const { container } = render(SelectInput, { props: { 'aria-label': 'Urutkan', children } });

        expect(screen.getByRole('combobox', { name: 'Urutkan' }).className).toContain('appearance-none');
        const arrow = container.querySelector('svg.lucide-chevron-down');
        expect(arrow?.getAttribute('aria-hidden')).toBe('true');
    });

    it('passes select attributes and events through', async () => {
        const onchange = vi.fn();
        render(SelectInput, { props: { 'aria-label': 'Urutkan', name: 'sort', form: 'filter-form', onchange, children } });

        const select = screen.getByRole('combobox', { name: 'Urutkan' });
        await fireEvent.change(select);

        expect(select.getAttribute('name')).toBe('sort');
        expect(select.getAttribute('form')).toBe('filter-form');
        expect(onchange).toHaveBeenCalledOnce();
    });
});
