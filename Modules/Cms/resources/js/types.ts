export interface PageFormData {
    title: string;
    slug: string;
    body: string;
    meta_title: string;
    meta_description: string;
    is_published: boolean;
}

export interface AdminPageRow {
    id: number;
    slug: string;
    title: string;
    is_published: boolean;
    required: boolean;
    placeholders: number;
    updated_at: string;
}

export interface AdminPage {
    id: number;
    slug: string;
    title: string;
    body: string;
    meta_title: string | null;
    meta_description: string | null;
    is_published: boolean;
    required: boolean;
}

export interface PublicPage {
    slug: string;
    title: string;
    body_html: string;
    meta_title: string | null;
    meta_description: string | null;
    updated_at: string;
}

export interface AdminBannerRow {
    id: number;
    title: string;
    image_url: string;
    link_url: string | null;
    starts_at: string | null;
    ends_at: string | null;
    sort_order: number;
    status: 'live' | 'scheduled' | 'ended' | 'off';
    status_label: string;
}

export interface AdminBanner {
    id: number;
    title: string;
    image_url: string;
    link_url: string | null;
    /** Nilai datetime-local dalam WIB, mis. 2026-12-20T08:00. */
    starts_at: string | null;
    ends_at: string | null;
    sort_order: number;
    is_active: boolean;
}

export interface BannerFormData {
    title: string;
    link_url: string;
    image: File | null;
    starts_at: string;
    ends_at: string;
    sort_order: string;
    is_active: boolean;
}

/** Jumlah penanda [ISI: …] yang belum dilengkapi; sama dengan hitungan server. */
export function placeholderCount(body: string): number {
    return body.split('[ISI:').length - 1;
}
