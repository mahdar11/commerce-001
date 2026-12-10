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

export interface AdminVariantRow {
    id: number;
    sku: string;
    label: string;
    price: number;
    compare_at_price: number | null;
    weight_g: number;
    status: 'active' | 'inactive';
}

export interface AttributeOption {
    id: number;
    code: string;
    name: string;
    values: { id: number; value: string; label: string }[];
}

export interface AdminProductImage {
    id: number;
    url: string;
    alt: string;
    variant_id: number | null;
}
