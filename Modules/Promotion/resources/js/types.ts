export type VoucherType = 'fixed' | 'percent';

export interface AdminVoucherRow {
    id: number;
    code: string;
    type: VoucherType;
    value: number;
    max_discount: number | null;
    min_subtotal: number;
    quota: number | null;
    used_count: number;
    for_resellers: boolean;
    starts_at: string | null;
    ends_at: string | null;
    status: 'live' | 'scheduled' | 'ended' | 'exhausted' | 'off';
    status_label: string;
}

export interface AdminVoucher {
    id: number;
    code: string;
    type: VoucherType;
    value: number;
    max_discount: number | null;
    min_subtotal: number;
    quota: number | null;
    per_customer_limit: number | null;
    used_count: number;
    for_resellers: boolean;
    /** Nilai datetime-local dalam WIB, mis. 2026-12-20T08:00. */
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
    category_ids: number[];
}

export interface CategoryOption {
    id: number;
    label: string;
}

export interface VoucherFormData {
    code: string;
    type: VoucherType;
    value: string;
    max_discount: string;
    min_subtotal: string;
    quota: string;
    per_customer_limit: string;
    starts_at: string;
    ends_at: string;
    category_ids: number[];
    for_resellers: boolean;
    is_active: boolean;
}
