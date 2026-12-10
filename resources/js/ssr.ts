import { createInertiaApp } from '@inertiajs/svelte';
import createServer from '@inertiajs/svelte/server';
import { render } from 'svelte/server';
import { pageModulePath } from './lib/pages';

const pages = import.meta.glob<{ default: unknown }>(
    '../../Modules/*/resources/js/pages/**/*.svelte',
    { eager: true },
);

createServer((page) =>
    createInertiaApp({
        page,
        resolve: (name) => {
            const module = pages[pageModulePath(name)];

            if (!module) {
                throw new Error(`Halaman tidak ditemukan: ${name}`);
            }

            return module as never;
        },
        setup({ App, props }) {
            const { body, head } = render(App, { props });

            return { html: body, head };
        },
    }),
);
