/** Kategori di menu header toko (kategori utama beserta anak langsung yang aktif). */
export interface MenuCategory {
    name: string;
    slug: string;
    children: { name: string; slug: string }[];
}

export interface StorePageLink {
    slug: string;
    title: string;
}

/** Tautan luar di footer; id sama dengan kunci di config/store.php. */
export interface StoreExternalLink {
    id: string;
    url: string;
}

/** Props bersama dari HandleInertiaRequests untuk halaman storefront. */
export interface StoreSharedProps {
    auth: { customer: { name: string } | null };
    flash: { success: string | null };
    /** cart_count: jumlah barang di keranjang; pages: halaman CMS yang sudah tayang (footer, tautan persetujuan). */
    store?: { categories: MenuCategory[]; cart_count?: number; pages?: StorePageLink[]; social?: StoreExternalLink[]; apps?: StoreExternalLink[] } | null;
}
