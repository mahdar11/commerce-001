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

export type CategoryGender = 'women' | 'men' | 'kids' | 'unisex';

export const categoryGenderLabels: Record<CategoryGender, string> = {
    women: 'Wanita',
    men: 'Pria',
    kids: 'Anak',
    unisex: 'Unisex',
};

export interface CategoryFormData {
    name: string;
    slug: string;
    parent_id: number | null;
    gender: CategoryGender;
    sort_order: number | string;
    is_active: boolean;
    requires_size_chart: boolean;
}

export interface AdminCategoryRow {
    id: number;
    name: string;
    slug: string;
    label: string;
    depth: number;
    parent_id: number | null;
    gender: CategoryGender;
    sort_order: number;
    is_active: boolean;
    requires_size_chart: boolean;
    products_count: number;
}

export interface SizeChartFormData {
    name: string;
    columns: string[];
    rows: string[][];
}

export interface AdminSizeChartRow {
    id: number;
    name: string;
    columns: string[];
    sizes: string[];
    products_count: number;
}

export interface AdminAttributeValue {
    id: number;
    value: string;
    label: string;
    hex_color: string | null;
    sort_order: number;
    variants_count: number;
}

export interface AdminAttribute {
    id: number;
    code: string;
    name: string;
    type: 'select' | 'swatch';
    values: AdminAttributeValue[];
}
