import '../css/app.css';

import { createInertiaApp } from '@inertiajs/svelte';
import { mount } from 'svelte';
import { pageModulePath } from './lib/pages';

const pages = import.meta.glob<{ default: unknown }>(
    '../../Modules/*/resources/js/pages/**/*.svelte',
);

createInertiaApp({
    resolve: (name) => {
        const load = pages[pageModulePath(name)];

        if (!load) {
            throw new Error(`Halaman tidak ditemukan: ${name}`);
        }

        return load() as never;
    },
    setup({ el, App, props }) {
        if (el) {
            mount(App, { target: el, props });
        }
    },
});
