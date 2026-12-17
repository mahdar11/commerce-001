/**
 * Pemilihan varian di halaman produk: pembeli memilih satu nilai per atribut (warna, ukuran),
 * lalu varian yang cocok dicari dari value_ids. Hanya tampilan; stok dan harga tetap dicek server.
 */
export interface PickerValue {
    id: number;
    label: string;
    hex_color: string | null;
}

export interface PickerOption {
    code: string;
    name: string;
    type: string;
    values: PickerValue[];
}

export interface PickerVariant {
    id: number;
    value_ids: number[];
    available: number;
}

export interface PickerImage {
    url: string;
    /** Versi kecil untuk deretan foto di bawah foto utama. */
    thumb_url: string;
    alt: string;
    variant_id: number | null;
}

/** Nilai terpilih per kode atribut; null bila belum dipilih. */
export type Selection = Record<string, number | null>;

export type ValueState = 'available' | 'sold_out' | 'unavailable';

function matching<V extends PickerVariant>(variants: V[], selection: Selection): V[] {
    const chosen = Object.values(selection).filter((id): id is number => id !== null);

    return variants.filter((variant) => chosen.every((id) => variant.value_ids.includes(id)));
}

export function findVariant<V extends PickerVariant>(variants: V[], options: PickerOption[], selection: Selection): V | null {
    if (options.some((option) => (selection[option.code] ?? null) === null)) {
        return null;
    }

    return matching(variants, selection)[0] ?? null;
}

/** Status satu nilai bila dipilih, dengan pilihan atribut lain tetap. */
export function valueState(variants: PickerVariant[], selection: Selection, code: string, valueId: number): ValueState {
    const candidates = matching(variants, { ...selection, [code]: valueId });

    if (candidates.length === 0) {
        return 'unavailable';
    }

    return candidates.some((variant) => variant.available > 0) ? 'available' : 'sold_out';
}

export function initialSelection(options: PickerOption[]): Selection {
    return Object.fromEntries(options.map((option) => [option.code, option.values.length === 1 ? option.values[0].id : null]));
}

/** Foto umum + foto varian berwarna sama dengan pilihan; semua foto bila warna belum dipilih. */
export function galleryFor<I extends PickerImage>(images: I[], variants: PickerVariant[], options: PickerOption[], selection: Selection): I[] {
    const color = options.find((option) => option.code === 'color');
    const chosen = color ? (selection[color.code] ?? null) : null;

    if (chosen === null) {
        return images;
    }

    const ids = new Set(variants.filter((variant) => variant.value_ids.includes(chosen)).map((variant) => variant.id));

    return images.filter((image) => image.variant_id === null || ids.has(image.variant_id));
}
