/** Props bersama dari HandleInertiaRequests untuk halaman admin. */
export interface AdminAuth {
    name: string;
    email: string;
    permissions: string[];
}

export interface AdminSharedProps {
    auth: { admin: AdminAuth | null };
    flash: { success: string | null };
}

export interface SelectOption {
    value: number | string;
    label: string;
}
