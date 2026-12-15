export interface Countdown {
    hours: number;
    minutes: number;
    seconds: number;
    expired: boolean;
}

/**
 * Sisa waktu sampai batas bayar. Detik dibulatkan ke atas agar 00:00 baru tampil tepat saat batasnya.
 * Hanya tampilan: boleh-tidaknya membayar tetap diputuskan server (`can_pay`).
 */
export function countdown(deadlineIso: string, nowMs: number): Countdown {
    const total = Math.max(0, Math.ceil((Date.parse(deadlineIso) - nowMs) / 1000));

    return {
        hours: Math.floor(total / 3600),
        minutes: Math.floor((total % 3600) / 60),
        seconds: total % 60,
        expired: total === 0,
    };
}
