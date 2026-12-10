import { describe, expect, it } from 'vitest';
import { addColumn, addRow, emptyTable, removeColumn, removeRow } from './sizeChartTable';

describe('sizeChartTable', () => {
    it('starts with a size column, two body measurements and S/M/L rows', () => {
        expect(emptyTable()).toEqual({
            columns: ['Ukuran', 'Lingkar dada', 'Panjang'],
            rows: [
                ['S', '', ''],
                ['M', '', ''],
                ['L', '', ''],
            ],
        });
    });

    it('adds a column with an empty cell in every row', () => {
        const table = addColumn({ columns: ['Ukuran', 'Panjang'], rows: [['S', '68'], ['M', '70']] });

        expect(table.columns).toEqual(['Ukuran', 'Panjang', '']);
        expect(table.rows).toEqual([['S', '68', ''], ['M', '70', '']]);
    });

    it('removes a column with its cells but never the size column or the last measurement', () => {
        const table = { columns: ['Ukuran', 'Lingkar dada', 'Panjang'], rows: [['S', '96', '68']] };

        expect(removeColumn(table, 1)).toEqual({ columns: ['Ukuran', 'Panjang'], rows: [['S', '68']] });
        expect(removeColumn(table, 0)).toBe(table);
        expect(removeColumn({ columns: ['Ukuran', 'Panjang'], rows: [['S', '68']] }, 1).columns).toEqual(['Ukuran', 'Panjang']);
    });

    it('adds an empty row as wide as the table and keeps at least one row', () => {
        const table = addRow({ columns: ['Ukuran', 'Panjang'], rows: [['S', '68']] });

        expect(table.rows).toEqual([['S', '68'], ['', '']]);
        expect(removeRow(table, 0).rows).toEqual([['', '']]);
        expect(removeRow({ columns: ['Ukuran', 'Panjang'], rows: [['S', '68']] }, 0).rows).toEqual([['S', '68']]);
    });

    it('does not change the table it was given', () => {
        const table = { columns: ['Ukuran', 'Panjang'], rows: [['S', '68']] };

        addColumn(table);
        addRow(table);

        expect(table).toEqual({ columns: ['Ukuran', 'Panjang'], rows: [['S', '68']] });
    });
});
