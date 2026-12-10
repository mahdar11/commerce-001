/** Props bersama dari HandleInertiaRequests untuk halaman storefront. */
export interface StoreSharedProps {
    auth: { customer: { name: string } | null };
    flash: { success: string | null };
}
