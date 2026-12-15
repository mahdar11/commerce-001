import { hydrate, mount, type Component, type ComponentType, type SvelteComponent } from 'svelte';

/** Inertia masih mengetik `App` sebagai komponen kelas, jadi kedua bentuk diterima. */
type AppComponent<Props extends Record<string, unknown>> = Component<Props> | ComponentType<SvelteComponent<Props>>;

/**
 * Menjalankan aplikasi Inertia di browser. Halaman yang sudah dirender SSR ditandai
 * `data-server-rendered="true"` dan harus di-hydrate: `mount` akan merender ulang seluruh
 * halaman di samping HTML dari server, sehingga header dan banner tampil dua kali.
 */
export function startApp<Props extends Record<string, unknown>>(
    el: HTMLElement | null,
    App: AppComponent<Props>,
    props: Props,
): void {
    if (!el) {
        return;
    }

    if (el.dataset.serverRendered === 'true') {
        hydrate(App, { target: el, props });

        return;
    }

    mount(App, { target: el, props });
}
