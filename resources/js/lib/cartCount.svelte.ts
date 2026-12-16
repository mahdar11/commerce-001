/**
 * Jumlah barang untuk tanda di ikon keranjang. Angka dari server ikut setiap halaman, tetapi
 * keranjang juga berubah lewat /api/v1/cart tanpa pindah halaman, dan tombol Kembali memulihkan
 * props lama. Karena itu angka terbaru disimpan di sini. Hanya diisi di browser, tidak saat SSR.
 */
let latest = $state<number | null>(null);

export function cartCount(fromPage: number): number {
    return latest ?? fromPage;
}

/** Setelah /api/v1/cart mengembalikan isi keranjang terbaru. */
export function countCart(cart: unknown): void {
    const items = (cart as { items?: { qty: number }[] } | null)?.items;

    if (Array.isArray(items)) {
        latest = items.reduce((sum, item) => sum + item.qty, 0);
    }
}

/** Setelah halaman baru datang dari server. */
export function syncCartCount(props: unknown): void {
    const count = (props as { store?: { cart_count?: number } | null }).store?.cart_count;

    if (typeof count === 'number') {
        latest = count;
    }
}
