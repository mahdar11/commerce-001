/**
 * Dialog konfirmasi (SweetAlert2) untuk aksi yang sulit dibatalkan.
 *
 * - Teks selalu lewat `text`/`titleText`, tidak pernah `html`: nama produk, toko, dan alamat berasal dari pengguna.
 * - Aksi berbahaya memfokuskan "Batal" lebih dulu agar Enter tidak langsung menghapus.
 * - SweetAlert2 dimuat saat dialog pertama dibuka, tidak ikut ke muatan awal halaman maupun SSR.
 */
import CircleQuestionMark from '@lucide/svelte/icons/circle-question-mark';
import TriangleAlert from '@lucide/svelte/icons/triangle-alert';
import { mount, unmount } from 'svelte';
import type { SweetAlertOptions } from 'sweetalert2';

export interface ConfirmOptions {
    title: string;
    text?: string;
    /** Label tombol yang spesifik, mis. "Hapus voucher", bukan "Ya". */
    confirmText: string;
    cancelText?: string;
    /** Hapus, batalkan, cabut: tombol merah dan fokus awal di "Batal". */
    danger?: boolean;
}

export interface ReasonOptions extends ConfirmOptions {
    label: string;
    placeholder?: string;
    maxLength?: number;
}

async function sweetAlert() {
    const [{ default: Swal }] = await Promise.all([
        import('sweetalert2/dist/sweetalert2.esm.js'),
        // CSS lewat Vite, bukan disuntikkan dari JavaScript.
        import('sweetalert2/dist/sweetalert2.css'),
    ]);

    return Swal;
}

/** Ikon Lucide menggantikan gambar bawaan SweetAlert2. */
function dialogIcon(danger: boolean): string {
    const target = document.createElement('span');
    const icon = mount(danger ? TriangleAlert : CircleQuestionMark, { target, props: { size: 28, strokeWidth: 1.75, 'aria-hidden': 'true' } });
    const html = target.innerHTML;
    void unmount(icon);

    return html;
}

function baseOptions({ title, text, confirmText, cancelText = 'Batal', danger = false }: ConfirmOptions): SweetAlertOptions {
    return {
        titleText: title,
        text,
        icon: danger ? 'warning' : 'question',
        iconHtml: dialogIcon(danger),
        iconColor: danger ? '#b91c1c' : '#133465',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        reverseButtons: true,
        focusCancel: danger,
        buttonsStyling: false,
        // Muncul dengan bahasa motion yang sama (animate-pop menghormati reduced motion); menutup tanpa animasi.
        showClass: { popup: 'animate-pop', backdrop: 'swal2-backdrop-show' },
        hideClass: { popup: '', backdrop: 'swal2-backdrop-hide' },
        customClass: {
            popup: 'dialog-popup',
            icon: 'dialog-icon',
            title: 'dialog-title',
            htmlContainer: 'dialog-text',
            actions: 'dialog-actions',
            confirmButton: danger ? 'dialog-button dialog-button-danger' : 'dialog-button dialog-button-primary',
            cancelButton: 'dialog-button dialog-button-secondary',
            inputLabel: 'dialog-label',
            input: 'dialog-input',
            validationMessage: 'dialog-validation',
        },
    };
}

/** true bila tombol aksi ditekan; false bila Batal, Escape, atau klik di luar dialog. */
export async function confirmDialog(options: ConfirmOptions): Promise<boolean> {
    const Swal = await sweetAlert();
    const result = await Swal.fire(baseOptions(options));

    return result.isConfirmed;
}

/** Meminta alasan wajib (mis. dikirim ke pembeli). null bila dibatalkan. */
export async function reasonDialog(options: ReasonOptions): Promise<string | null> {
    const Swal = await sweetAlert();
    const result = await Swal.fire({
        ...baseOptions(options),
        input: 'textarea',
        inputLabel: options.label,
        inputPlaceholder: options.placeholder,
        inputAttributes: { maxlength: String(options.maxLength ?? 255), autocomplete: 'off' },
        inputValidator: (value: string) => (value.trim() === '' ? 'Isi alasannya dulu.' : undefined),
    });

    return result.isConfirmed ? String(result.value).trim() : null;
}
