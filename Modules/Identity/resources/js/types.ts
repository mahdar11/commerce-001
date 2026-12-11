export type AdminStatus = 'active' | 'invited' | 'no_two_factor' | 'inactive';

export interface AdminUserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string | null;
    status: AdminStatus;
    status_label: string;
    last_login_at: string | null;
    is_self: boolean;
}

export interface EditableAdminUser {
    id: number;
    name: string;
    email: string;
    role: string | null;
    is_active: boolean;
    has_two_factor: boolean;
    is_self: boolean;
}

export interface RoleOption {
    value: string;
    label: string;
    summary: string;
}

export interface AdminUserFormData {
    name: string;
    email: string;
    role: string;
}
