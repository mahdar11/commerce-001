import { describe, expect, it } from 'vitest';
import type { ListingFilterValues } from '../types';
import { discountPercent, filtersFromForm, listingQuery, pageWindow, sortOptions } from './listing';

const none: ListingFilterValues = {
    q: null,
    category: null,
    gender: null,
    min_price: null,
    max_price: null,
    size: [],
    color: [],
    brand: [],
    in_stock: false,
    sort: 'newest',
};

describe('listingQuery', () => {
    it('is empty for the default listing', () => {
        expect(listingQuery(none)).toBe('');
        expect(listingQuery({ ...none, q: 'gamis', sort: 'relevance' })).toBe('?q=gamis');
    });

    it('writes every filter in the shape the server reads, keeping commas readable', () => {
        expect(listingQuery({
            q: 'gamis & hitam',
            category: 'wanita',
            gender: 'women',
            min_price: 100000,
            max_price: 200000,
            size: ['M', 'L'],
            color: ['HTM'],
            brand: ['zahra', 'amira'],
            in_stock: true,
            sort: 'price_asc',
        }, 3)).toBe('?q=gamis%20%26%20hitam&category=wanita&gender=women&min_price=100000&max_price=200000&size=M,L&color=HTM&brand=zahra,amira&in_stock=1&sort=price_asc&page=3');
    });

    it('keeps a zero minimum price and writes newest explicitly when there is a keyword', () => {
        expect(listingQuery({ ...none, min_price: 0 })).toBe('?min_price=0');
        expect(listingQuery({ ...none, q: 'kaos', sort: 'newest' })).toBe('?q=kaos&sort=newest');
    });
});

describe('filtersFromForm', () => {
    it('reads checkboxes, prices and sort, keeping the keyword that is not in the form', () => {
        const form = new FormData();
        form.append('size[]', 'M');
        form.append('size[]', 'L');
        form.append('color[]', 'HTM');
        form.append('brand[]', 'zahra');
        form.append('min_price', ' 50000 ');
        form.append('max_price', 'abc');
        form.append('in_stock', '1');
        form.append('sort', 'price_desc');

        expect(filtersFromForm(form, { ...none, q: 'gamis', sort: 'relevance' })).toEqual({
            ...none,
            q: 'gamis',
            size: ['M', 'L'],
            color: ['HTM'],
            brand: ['zahra'],
            min_price: 50000,
            in_stock: true,
            sort: 'price_desc',
        });
    });

    it('drops relevance once the keyword is cleared', () => {
        const form = new FormData();
        form.append('q', '  ');
        form.append('sort', 'relevance');

        expect(filtersFromForm(form, { ...none, q: 'gamis', sort: 'relevance' })).toMatchObject({ q: null, sort: 'newest' });
    });
});

describe('pageWindow', () => {
    it('shows every page when there are few', () => {
        expect(pageWindow(2, 4)).toEqual([1, 2, 3, 4]);
    });

    it('collapses distant pages into gaps', () => {
        expect(pageWindow(10, 20)).toEqual([1, null, 8, 9, 10, 11, 12, null, 20]);
        expect(pageWindow(1, 20)).toEqual([1, 2, 3, null, 20]);
    });
});

it('offers relevance only with a keyword and rounds the discount badge', () => {
    expect(sortOptions(false).map((o) => o.value)).not.toContain('relevance');
    expect(sortOptions(true)[0]?.value).toBe('relevance');
    expect(discountPercent(150000, 180000)).toBe(17);
});
