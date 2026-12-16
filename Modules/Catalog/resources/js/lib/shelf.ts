const choices = [4, 5, 6] as const;

/**
 * Jumlah kolom rak beranda di layar lebar (docs/Design-system.md: tidak ada kartu yang tersisa
 * sendirian di baris terakhir). Pembagian habis didahulukan, lalu baris terakhir yang paling penuh.
 */
export function shelfColumns(count: number): (typeof choices)[number] {
    if (count < 4) {
        return 4;
    }

    return choices.find((columns) => count % columns === 0)
        ?? choices.reduce((best, columns) => ((count % columns) / columns > (count % best) / best ? columns : best));
}

/** Kelas ditulis lengkap agar terpindai Tailwind. */
export const shelfColumnClass = { 4: 'lg:grid-cols-4', 5: 'lg:grid-cols-5', 6: 'lg:grid-cols-6' };
