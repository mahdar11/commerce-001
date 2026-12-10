/**
 * Panggilan JSON ke /api/v1 dari storefront. Memakai cookie sesi (route API berada di grup web)
 * dan token CSRF dari cookie XSRF-TOKEN, sama seperti yang dikirim Inertia.
 */
export type HttpMethod = 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';

export interface ApiError {
    message?: string;
    code?: string;
    errors?: Record<string, string[]>;
}

export interface ApiResult<T> {
    ok: boolean;
    status: number;
    data: T;
}

export function xsrfToken(): string | null {
    const match = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='));

    return match ? decodeURIComponent(match.slice('XSRF-TOKEN='.length)) : null;
}

export async function apiRequest<T = unknown>(
    method: HttpMethod,
    url: string,
    body?: unknown,
    headers: Record<string, string> = {},
): Promise<ApiResult<T>> {
    const token = xsrfToken();

    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-XSRF-TOKEN': token } : {}),
                ...headers,
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
        const data = (await response.json().catch(() => ({}))) as T;

        return { ok: response.ok, status: response.status, data };
    } catch {
        return { ok: false, status: 0, data: { message: 'Koneksi terputus. Coba lagi.' } as T };
    }
}

/** Pesan pertama untuk ditampilkan dari respons error (FSD §1: {message, code, errors}). */
export function firstError(data: unknown): string {
    const error = (data ?? {}) as ApiError;
    const fieldError = Object.values(error.errors ?? {})[0]?.[0];

    return fieldError ?? error.message ?? 'Terjadi kesalahan. Coba lagi.';
}
