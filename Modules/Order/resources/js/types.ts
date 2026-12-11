export interface OrderSummary {
    ulid: string;
    number: string;
    status: string;
    status_label: string;
    grand_total: number;
    item_count: number;
    created_at: string;
}

export interface OrderItem {
    variant_id: number;
    product_name: string;
    variant_label: string;
    sku: string;
    unit_price: number;
    qty: number;
    line_total: number;
}

/** Satu baris riwayat dari kurir; waktu ISO 8601 UTC. */
export interface TrackingRow {
    occurred_at: string;
    description: string;
    location: string | null;
}

export interface OrderShipment {
    service_name: string;
    awb_number: string | null;
    status: string;
    status_label: string;
    delivered_at: string | null;
    /** Terbaru di atas. */
    tracking: TrackingRow[];
}

export interface OrderComplaint {
    category: string;
    category_label: string;
    description: string;
    created_at: string;
    resolved_at: string | null;
    /** Penyelesaian dari tim kami, tampil ke pembeli. */
    resolution_note: string | null;
}

export interface ComplaintCategoryOption {
    value: string;
    label: string;
}

export interface OrderDetail {
    ulid: string;
    number: string;
    status: string;
    status_label: string;
    subtotal: number;
    discount_total: number;
    voucher_code: string | null;
    shipping_cost: number;
    insurance_cost: number;
    grand_total: number;
    total_weight_g: number;
    shipping_address: {
        recipient_name: string;
        phone: string;
        address_line: string;
        district: string;
        city: string;
        province: string;
        postal_code: string;
    };
    notes: string | null;
    payment_expires_at: string;
    paid_at: string | null;
    cancelled_at: string | null;
    cancel_reason: string | null;
    created_at: string;
    can_cancel: boolean;
    can_pay: boolean;
    shipment: OrderShipment | null;
    complaint: OrderComplaint | null;
    /** Batas mengajukan komplain; null bila tidak bisa lagi. */
    can_complain_until: string | null;
    /** Ada sejak order dibayar. */
    invoice_url: string | null;
    items: OrderItem[];
}

/** Warna badge per status order. */
export function statusTone(status: string): string {
    switch (status) {
        case 'pending_payment':
            return 'bg-amber-50 text-amber-800 border-amber-200';
        case 'cancelled':
        case 'expired':
        case 'delivery_failed':
            return 'bg-neutral-100 text-neutral-700 border-neutral-200';
        default:
            return 'bg-green-50 text-green-800 border-green-200';
    }
}
