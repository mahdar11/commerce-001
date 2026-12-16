export interface ProductFormData {
    name: string;
    code: string;
    slug: string;
    category_id: number | string | null;
    size_chart_id: number | string | null;
    brand_id?: number | string | null;
    tag_ids?: number[];
}

export interface ProductFormOptions {
    categories: { id: number; label: string }[];
    size_charts: { id: number; name: string }[];
    brands: { id: number; name: string }[];
    tags: { id: number; name: string }[];
}

export interface AdminTag {
    id: number;
    name: string;
    slug: string;
    show_badge: boolean;
    home_position: number | null;
}

export interface AdminTagRow extends AdminTag {
    products_count: number;
}

export interface TagFormData {
    name: string;
    slug: string;
    show_badge: boolean;
    /** Kosong = tidak tampil di beranda. */
    home_position: number | string;
}

/** Banner beranda yang sedang tayang; judulnya menjadi teks alternatif gambar. */
export interface StoreBanner {
    title: string;
    image_url: string;
    link_url: string | null;
}

/** Rak produk satu tag di beranda. */
export interface TagShelf {
    tag: { name: string; slug: string };
    products: ProductCard[];
}

export interface AdminBrand {
    id: number;
    name: string;
    slug: string;
    logo_url: string | null;
}

export interface AdminBrandRow extends AdminBrand {
    products_count: number;
}

export interface BrandFormData {
    name: string;
    slug: string;
    logo: File | null;
    remove_logo: boolean;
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

/** Kartu produk di beranda, kategori, dan pencarian. Harga dari PriceResolver untuk pembeli ini. */
export interface ProductCard {
    slug: string;
    name: string;
    price: number;
    price_varies: boolean;
    compare_at_price: number | null;
    image: { url: string; alt: string } | null;
    in_stock: boolean;
    colors: { label: string; hex_color: string | null }[];
    /** Nama tag berlabel (maks. 2), mis. "Best Seller". */
    badges: string[];
}

export interface CategoryLink {
    name: string;
    slug: string;
}

/** Kotak kategori di beranda; foto dari produk terbaru di kategori itu. */
export interface CategoryTile extends CategoryLink {
    image_url: string | null;
}

export interface ListingFilterValues {
    q: string | null;
    category: string | null;
    gender: string | null;
    min_price: number | null;
    max_price: number | null;
    size: string[];
    color: string[];
    /** Slug brand. */
    brand: string[];
    in_stock: boolean;
    sort: string;
}

export interface ListingFacets {
    sizes: { value: string; label: string }[];
    colors: { value: string; label: string; hex_color: string | null }[];
    brands: { value: string; label: string }[];
}

export interface ProductPage {
    data: ProductCard[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}
