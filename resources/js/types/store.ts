/** Kategori di menu header toko (kategori utama beserta anak langsung yang aktif). */
export interface MenuCategory {
    name: string;
    slug: string;
    children: { name: string; slug: string }[];
}

/** Props bersama dari HandleInertiaRequests untuk halaman storefront. */
export interface StoreSharedProps {
    auth: { customer: { name: string } | null };
    flash: { success: string | null };
    store?: { categories: MenuCategory[] } | null;
}
