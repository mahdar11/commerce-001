import { describe, expect, it } from 'vitest';
import { findVariant, galleryFor, initialSelection, valueState, type PickerOption, type PickerVariant } from './variantPicker';

// Warna: Hitam (1), Navy (2). Ukuran: S (10), M (11), L (12).
const options: PickerOption[] = [
    { code: 'color', name: 'Warna', type: 'swatch', values: [{ id: 1, label: 'Hitam', hex_color: '#111' }, { id: 2, label: 'Navy', hex_color: '#124' }] },
    { code: 'size', name: 'Ukuran', type: 'select', values: [{ id: 10, label: 'S', hex_color: null }, { id: 11, label: 'M', hex_color: null }, { id: 12, label: 'L', hex_color: null }] },
];
const variants: PickerVariant[] = [
    { id: 100, value_ids: [1, 10], available: 3 },
    { id: 101, value_ids: [1, 11], available: 0 },
    { id: 102, value_ids: [2, 10], available: 1 },
    // Navy M tidak ada; L hanya Hitam.
    { id: 103, value_ids: [1, 12], available: 4 },
];

describe('findVariant', () => {
    it('finds the variant once every option has a value', () => {
        expect(findVariant(variants, options, { color: 2, size: 10 })?.id).toBe(102);
    });

    it('returns null while an option is still empty or the combination does not exist', () => {
        expect(findVariant(variants, options, { color: 1, size: null })).toBeNull();
        expect(findVariant(variants, options, { color: 2, size: 11 })).toBeNull();
    });
});

describe('valueState', () => {
    it('marks a size sold out or missing for the chosen color', () => {
        const selection = { color: 2, size: null };

        expect(valueState(variants, selection, 'size', 10)).toBe('available');
        expect(valueState(variants, selection, 'size', 11)).toBe('unavailable');
        expect(valueState(variants, selection, 'size', 12)).toBe('unavailable');
    });

    it('marks a value sold out when every matching variant has no stock', () => {
        expect(valueState(variants, { color: 1, size: null }, 'size', 11)).toBe('sold_out');
    });

    it('judges a value without the option itself, so the buyer can switch color freely', () => {
        expect(valueState(variants, { color: 1, size: 10 }, 'color', 2)).toBe('available');
        expect(valueState(variants, { color: 1, size: 12 }, 'color', 2)).toBe('unavailable');
    });
});

describe('initialSelection', () => {
    it('preselects options that have a single value and leaves the rest empty', () => {
        const single: PickerOption[] = [options[0], { ...options[1], values: [options[1].values[0]] }];

        expect(initialSelection(single)).toEqual({ color: null, size: 10 });
    });
});

describe('galleryFor', () => {
    const images = [
        { url: 'umum.webp', thumb_url: 'umum.webp', alt: 'Umum', variant_id: null },
        { url: 'navy.webp', thumb_url: 'navy.webp', alt: 'Navy', variant_id: 102 },
        { url: 'hitam.webp', thumb_url: 'hitam.webp', alt: 'Hitam', variant_id: 100 },
    ];

    it('shows the photos of the chosen color plus the general ones', () => {
        expect(galleryFor(images, variants, options, { color: 2, size: null }).map((i) => i.url)).toEqual(['umum.webp', 'navy.webp']);
    });

    it('shows every photo before a color is chosen', () => {
        expect(galleryFor(images, variants, options, { color: null, size: null })).toHaveLength(3);
    });
});
