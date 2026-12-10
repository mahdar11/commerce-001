export interface ProductFormData {
    name: string;
    code: string;
    slug: string;
    category_id: number | string | null;
    size_chart_id: number | string | null;
}

export interface ProductFormOptions {
    categories: { id: number; label: string }[];
    size_charts: { id: number; name: string }[];
}

export interface AdminProductRow {
    id: number;
    name: string;
    code: string | null;
    status: 'draft' | 'active' | 'archived';
    status_label: string;
    category: string | null;
    variants_count: number;
}
