/** Bentuk keranjang dari CartView (GET /api/v1/cart dan halaman /cart). */
export type CartLineStatus = 'ok' | 'out_of_stock' | 'insufficient_stock' | 'unavailable';

export interface CartLine {
    id: number;
    variant_id: number;
    sku: string;
    product_name: string;
    product_slug: string;
    label: string;
    image_url: string | null;
    qty: number;
    unit_price: number;
    added_unit_price: number;
    price_changed: boolean;
    line_total: number;
    available: number;
    status: CartLineStatus;
}

export interface Cart {
    items: CartLine[];
    subtotal: number;
    total_weight_g: number;
    item_count: number;
    checkout_ready: boolean;
}
