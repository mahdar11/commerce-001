export interface Preset {
    label: string;
    from: string;
    to: string;
}

const wib = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' });

/** Pilihan periode cepat; tanggalnya menurut waktu toko (WIB). */
export function presets(now: Date = new Date()): Preset[] {
    const to = wib.format(now);
    const back = (days: number) => new Date(Date.parse(`${to}T00:00:00Z`) - days * 86_400_000).toISOString().slice(0, 10);

    return [
        { label: 'Hari ini', from: to, to },
        { label: '7 hari', from: back(6), to },
        { label: '30 hari', from: back(29), to },
        { label: 'Bulan ini', from: `${to.slice(0, 7)}-01`, to },
        { label: '1 tahun', from: back(364), to },
    ];
}
