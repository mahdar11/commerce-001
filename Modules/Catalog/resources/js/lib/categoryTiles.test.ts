import { describe, expect, it } from 'vitest';
import { tileLayout } from './categoryTiles';

describe('category tile layout', () => {
    it('gives five or seven categories one large tile next to two full rows', () => {
        expect(tileLayout(5)).toEqual({ columns: 3, large: true });
        expect(tileLayout(7)).toEqual({ columns: 4, large: true });
    });

    it('fills every row with equal tiles for the other counts', () => {
        for (const [count, columns] of [[2, 2], [3, 3], [4, 4], [6, 3], [8, 4], [9, 3], [12, 4]]) {
            expect(tileLayout(count)).toEqual({ columns, large: false });
        }
    });

    it('never leaves a single tile alone in the last row', () => {
        for (let count = 2; count <= 30; count++) {
            const { columns, large } = tileLayout(count);
            const cells = large ? count + 1 : count;
            expect(cells % columns, `${count} kategori`).not.toBe(1);
        }
    });
});
