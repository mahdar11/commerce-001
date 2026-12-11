import type { ListingFilterValues } from '../types';

/** Urutan tampil di pilihan "Urutkan". Relevansi hanya ada bila ada kata kunci. */
export function sortOptions(hasKeyword: boolean): { value: string; label: string }[] {
    return [
        ...(hasKeyword ? [{ value: 'relevance', label: 'Paling relevan' }] : []),
        { value: 'newest', label: 'Terbaru' },
        { value: 'bestselling', label: 'Terlaris' },
        { value: 'price_asc', label: 'Harga terendah' },
        { value: 'price_desc', label: 'Harga tertinggi' },
    ];
}

export const genderOptions = [
    { value: 'women', label: 'Wanita' },
    { value: 'men', label: 'Pria' },
    { value: 'kids', label: 'Anak' },
];

function defaultSort(filters: ListingFilterValues): string {
    return filters.q ? 'relevance' : 'newest';
}

/**
 * Query string daftar produk, sama dengan yang dibaca server (ListingFilters::fromQuery).
 * Nilai kosong dan urutan bawaan tidak ditulis agar URL pendek dan satu halaman satu URL.
 */
export function listingQuery(filters: ListingFilterValues, page = 1): string {
    const parts: string[] = [];
    const add = (key: string, value: string) => parts.push(`${key}=${encodeURIComponent(value)}`);

    if (filters.q) add('q', filters.q);
    if (filters.category) add('category', filters.category);
    if (filters.gender) add('gender', filters.gender);
    if (filters.min_price !== null) add('min_price', String(filters.min_price));
    if (filters.max_price !== null) add('max_price', String(filters.max_price));
    if (filters.size.length > 0) add('size', filters.size.join(','));
    if (filters.color.length > 0) add('color', filters.color.join(','));
    if (filters.brand.length > 0) add('brand', filters.brand.join(','));
    if (filters.in_stock) add('in_stock', '1');
    if (filters.sort !== defaultSort(filters)) add('sort', filters.sort);
    if (page > 1) add('page', String(page));

    return parts.length > 0 ? `?${parts.join('&').replaceAll('%2C', ',')}` : '';
}

/** Rupiah utuh dari input harga; kosong atau tidak valid berarti tanpa batas. */
export function parsePrice(value: FormDataEntryValue | null): number | null {
    if (typeof value !== 'string' || !/^\d{1,10}$/.test(value.trim())) {
        return null;
    }

    return Number(value.trim());
}

/** Filter dari isi form filter. Nilai yang tidak ada di form (mis. q) diambil dari $current. */
export function filtersFromForm(form: FormData, current: ListingFilterValues): ListingFilterValues {
    const text = (key: string): string | null => {
        const value = form.get(key);

        return typeof value === 'string' && value.trim() !== '' ? value.trim() : null;
    };
    const next: ListingFilterValues = {
        q: form.has('q') ? text('q') : current.q,
        category: form.has('category') ? text('category') : current.category,
        gender: form.has('gender') ? text('gender') : current.gender,
        min_price: parsePrice(form.get('min_price')),
        max_price: parsePrice(form.get('max_price')),
        size: form.getAll('size[]').filter((v): v is string => typeof v === 'string'),
        color: form.getAll('color[]').filter((v): v is string => typeof v === 'string'),
        brand: form.getAll('brand[]').filter((v): v is string => typeof v === 'string'),
        in_stock: form.get('in_stock') === '1',
        sort: text('sort') ?? current.sort,
    };

    // Urutan relevansi tidak berlaku lagi bila kata kunci dihapus.
    if (next.sort === 'relevance' && !next.q) {
        next.sort = 'newest';
    }

    return next;
}

/** Nomor halaman untuk navigasi: 1 … 4 5 [6] 7 8 … 20. null = elipsis. */
export function pageWindow(current: number, last: number, radius = 2): (number | null)[] {
    const pages: (number | null)[] = [];
    for (let page = 1; page <= last; page++) {
        if (page === 1 || page === last || Math.abs(page - current) <= radius) {
            pages.push(page);
        } else if (pages[pages.length - 1] !== null) {
            pages.push(null);
        }
    }

    return pages;
}

export function discountPercent(price: number, compareAt: number): number {
    return Math.round(((compareAt - price) / compareAt) * 100);
}
