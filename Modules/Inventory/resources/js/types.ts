export type StockState = 'ok' | 'low' | 'out';

export interface StockRow {
    variant_id: number;
    product_name: string;
    label: string;
    sku: string;
    image_url: string | null;
    purchasable: boolean;
    on_hand: number;
    reserved: number;
    available: number;
    threshold: number;
    state: StockState;
}

export interface StockMovementRow {
    type: string;
    type_label: string;
    qty: number;
    note: string | null;
    actor: string | null;
    created_at: string;
}

export const stockStateLabel: Record<StockState, string> = {
    ok: 'Aman',
    low: 'Menipis',
    out: 'Habis',
};

export const stockStateTone: Record<StockState, string> = {
    ok: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    low: 'border-amber-200 bg-amber-50 text-amber-900',
    out: 'border-red-200 bg-red-50 text-red-800',
};

/** Jumlah mutasi bertanda: masuk/penyesuaian naik pakai "+", keluar pakai "−". */
export function signedQty(movement: Pick<StockMovementRow, 'type' | 'qty'>): string {
    const outgoing = movement.type === 'out' || movement.type === 'reserve';
    const value = outgoing ? -Math.abs(movement.qty) : movement.qty;

    return value > 0 ? `+${value}` : value < 0 ? `−${Math.abs(value)}` : '0';
}
