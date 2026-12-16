import { describe, expect, it } from 'vitest';
import { shelfColumns } from './shelf';

describe('shelf columns', () => {
    it('fills every row on a wide screen so no card is left alone', () => {
        for (const [count, columns] of [[4, 4], [5, 5], [6, 6], [8, 4], [10, 5], [12, 4]]) {
            expect(shelfColumns(count)).toBe(columns);
        }
    });

    it('keeps the card size normal for a few products', () => {
        expect([1, 2, 3].map(shelfColumns)).toEqual([4, 4, 4]);
    });

    it('picks the fullest last row when the count cannot be divided evenly', () => {
        expect(shelfColumns(7)).toBe(4);
        expect(shelfColumns(9)).toBe(5);
    });
});
