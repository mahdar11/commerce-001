import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/svelte';
import { syncCartCount } from './lib/cartCount.svelte';
import { pageModulePath } from './lib/pages';
import { startApp } from './lib/startApp';

const pages = import.meta.glob<{ default: unknown }>(
    '../../Modules/*/resources/js/pages/**/*.svelte',
);

router.on('success', (event) => syncCartCount(event.detail.page.props));

createInertiaApp({
    resolve: (name) => {
        const load = pages[pageModulePath(name)];

        if (!load) {
            throw new Error(`Halaman tidak ditemukan: ${name}`);
        }

        return load() as never;
    },
    setup({ el, App, props }) {
        startApp(el, App, props);
    },
});
