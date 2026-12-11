export type Outcome = 'success' | 'rejected' | 'denied' | 'error';

export interface AuditFilters {
    admin: number | null;
    area: string | null;
    outcome: string | null;
    from: string | null;
    to: string | null;
}

export interface ActivityRow {
    id: number;
    created_at: string;
    actor: string | null;
    label: string;
    event: string;
    area: string | null;
    subject_type: string | null;
    subject_id: string | null;
    subject_url: string | null;
    outcome: Outcome;
    ip_address: string | null;
    properties: { input?: Record<string, unknown>; errors?: string[]; status?: number; changes?: ActivityChange[] };
}

/** Nilai sebelum → sesudah untuk harga dan stok. */
export interface ActivityChange {
    subject_type: string;
    subject_id: string;
    label: string | null;
    fields: Record<string, { from: unknown; to: unknown }>;
}
