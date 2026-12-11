import type { AuditFilters, Outcome } from '../types';

export const outcomeLabel: Record<Outcome, string> = {
    success: 'Berhasil',
    rejected: 'Ditolak',
    denied: 'Tanpa izin',
    error: 'Galat',
};

export const outcomeTone: Record<Outcome, string> = {
    success: 'bg-green-50 text-green-800 border-green-200',
    rejected: 'bg-amber-50 text-amber-800 border-amber-200',
    denied: 'bg-red-50 text-red-800 border-red-200',
    error: 'bg-red-50 text-red-800 border-red-200',
};

/** URL halaman audit untuk filter; nilai kosong tidak ditulis. */
export function auditHref(filters: AuditFilters): string {
    const params = new URLSearchParams();
    for (const key of ['admin', 'area', 'outcome', 'from', 'to'] as const) {
        const value = filters[key];
        if (value !== null && value !== '') {
            params.set(key, String(value));
        }
    }
    const query = params.toString();

    return query === '' ? '/admin/audit' : `/admin/audit?${query}`;
}

/** Isi input untuk ditampilkan: teks apa adanya, selain itu JSON ringkas. */
export function displayValue(value: unknown): string {
    if (value === null || value === undefined) {
        return '—';
    }
    if (typeof value === 'string') {
        return value;
    }

    return JSON.stringify(value);
}
