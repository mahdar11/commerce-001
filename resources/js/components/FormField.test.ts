import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it } from 'vitest';
import FormField from './FormField.svelte';

describe('FormField', () => {
    afterEach(() => cleanup());

    it('links the label to the input and uses the requested type', () => {
        render(FormField, {
            props: { id: 'email', name: 'email', label: 'Email', type: 'email' },
        });

        const input = screen.getByLabelText('Email');
        expect(input.getAttribute('type')).toBe('email');
        expect(input.getAttribute('aria-invalid')).toBeNull();
    });

    it('announces the validation error and marks the input as invalid', () => {
        render(FormField, {
            props: {
                id: 'email',
                name: 'email',
                label: 'Email',
                error: 'Email wajib diisi.',
            },
        });

        expect(screen.getByRole('alert').textContent).toContain('Email wajib diisi.');
        expect(screen.getByLabelText('Email').getAttribute('aria-invalid')).toBe('true');
    });

    it('describes the input with its hint and error, and can be read only', () => {
        render(FormField, {
            props: {
                id: 'slug',
                name: 'slug',
                label: 'Slug',
                hint: 'Terkunci setelah produk tayang.',
                error: 'Slug sudah dipakai.',
                readonly: true,
            },
        });

        const input = screen.getByLabelText('Slug');
        expect(input.getAttribute('aria-describedby')).toBe('slug-hint slug-error');
        expect(input.hasAttribute('readonly')).toBe(true);
        expect(screen.getByText('Terkunci setelah produk tayang.').id).toBe('slug-hint');
    });
});
