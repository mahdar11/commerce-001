const wib = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
});

/** Waktu dari server (ISO 8601, UTC) ditampilkan dalam WIB, zona waktu toko. */
export function formatDateTime(iso: string): string {
    const parts = Object.fromEntries(wib.formatToParts(new Date(iso)).map((part) => [part.type, part.value]));

    return `${parts.day} ${parts.month} ${parts.year}, ${parts.hour}.${parts.minute} WIB`;
}

const wibDate = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', day: 'numeric', month: 'long', year: 'numeric' });

/** Tanggal saja dalam WIB, mis. "11 Desember 2026". */
export function formatDate(iso: string): string {
    return wibDate.format(new Date(iso));
}
