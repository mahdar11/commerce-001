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
});
