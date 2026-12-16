export interface TileLayout {
    columns: 2 | 3 | 4 | 5;
    /** Kotak pertama setinggi dua baris; sisanya mengisi dua baris di sampingnya. */
    large: boolean;
}

const choices = [4, 3, 5] as const;

/**
 * Susunan kotak kategori di layar lebar (docs/Design-system.md: tidak ada kotak yang tersisa
 * sendirian di baris terakhir), berapa pun jumlah kategori yang aktif.
 */
export function tileLayout(count: number): TileLayout {
    if (count === 5 || count === 7) {
        return { columns: count === 5 ? 3 : 4, large: true };
    }
    if (count <= 2) {
        return { columns: 2, large: false };
    }

    const columns = choices.find((option) => count % option === 0)
        ?? choices.reduce<(typeof choices)[number]>((best, option) => ((count % option) / option > (count % best) / best ? option : best), 4);

    return { columns, large: false };
}
