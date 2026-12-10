/**
 * Operasi tabel size chart di form admin. Kolom pertama selalu label ukuran; setiap fungsi
 * mengembalikan tabel baru tanpa mengubah tabel asal. Batas bentuk tabel tetap dicek server.
 */
export interface SizeChartTableData {
    columns: string[];
    rows: string[][];
}

export const MAX_COLUMNS = 10;
export const MAX_ROWS = 30;

export function emptyTable(): SizeChartTableData {
    return {
        columns: ['Ukuran', 'Lingkar dada', 'Panjang'],
        rows: ['S', 'M', 'L'].map((size) => [size, '', '']),
    };
}

export function addColumn(table: SizeChartTableData): SizeChartTableData {
    return {
        columns: [...table.columns, ''],
        rows: table.rows.map((row) => [...row, '']),
    };
}

/** Kolom ukuran (indeks 0) dan kolom ukuran badan terakhir tidak bisa dihapus. */
export function removeColumn(table: SizeChartTableData, index: number): SizeChartTableData {
    if (index === 0 || table.columns.length <= 2) {
        return table;
    }

    return {
        columns: table.columns.filter((_, i) => i !== index),
        rows: table.rows.map((row) => row.filter((_, i) => i !== index)),
    };
}

export function addRow(table: SizeChartTableData): SizeChartTableData {
    return {
        columns: table.columns,
        rows: [...table.rows, table.columns.map(() => '')],
    };
}

export function removeRow(table: SizeChartTableData, index: number): SizeChartTableData {
    if (table.rows.length <= 1) {
        return table;
    }

    return {
        columns: table.columns,
        rows: table.rows.filter((_, i) => i !== index),
    };
}
