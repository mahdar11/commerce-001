export interface SalesPoint {
    /** Y-m-d; awal bulan bila dikelompokkan per bulan. */
    date: string;
    orders: number;
    net: number;
}

export interface SalesReportProps {
    period: { from: string; to: string };
    totals: { orders: number; units: number; goods: number; discount: number; net: number; shipping: number; received: number };
    bucket: 'day' | 'month';
    series: SalesPoint[];
    top_products: { product_id: number; name: string; units: number; revenue: number }[];
    can_export: boolean;
}

export interface DashboardProps {
    sales: Record<'today' | 'yesterday', { orders: number; net: number }> | null;
    orders: { to_process: number; awb_failed: number; complaints: number; delivery_failed: number } | null;
    stock: { low: number; out: number; items: { variant_id: number; product_name: string; label: string; sku: string; available: number }[] } | null;
}
