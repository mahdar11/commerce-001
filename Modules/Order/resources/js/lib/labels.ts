import { firstError, xsrfToken } from '@/lib/api';

/**
 * Cetak label massal: POST daftar ulid, PDF dibuka di tab baru. Tab dibuka lebih dulu (masih dalam
 * klik pengguna) agar tidak diblokir browser, lalu diarahkan ke PDF atau ditutup bila gagal.
 *
 * @returns null bila berhasil, atau pesan error untuk ditampilkan
 */
export async function printLabels(ulids: string[]): Promise<string | null> {
    const tab = window.open('', '_blank');
    const token = xsrfToken();

    try {
        const response = await fetch('/admin/orders/labels', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                // JSON lebih dulu agar error validasi dijawab 422 JSON, bukan redirect.
                Accept: 'application/json, application/pdf',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-XSRF-TOKEN': token } : {}),
            },
            body: JSON.stringify({ orders: ulids }),
        });

        if (!response.ok) {
            tab?.close();

            return firstError(await response.json().catch(() => ({})));
        }

        const url = URL.createObjectURL(await response.blob());
        setTimeout(() => URL.revokeObjectURL(url), 60_000);
        if (tab) {
            tab.location.href = url;
        } else {
            window.location.assign(url);
        }

        return null;
    } catch {
        tab?.close();

        return 'Koneksi terputus. Coba lagi.';
    }
}
