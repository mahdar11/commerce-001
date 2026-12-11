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

/** Jumlah penanda [ISI: …] yang belum dilengkapi; sama dengan hitungan server. */
export function placeholderCount(body: string): number {
    return body.split('[ISI:').length - 1;
}
