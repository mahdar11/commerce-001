import { afterEach, describe, expect, it, vi } from 'vitest';

const svelte = vi.hoisted(() => ({ mount: vi.fn(), hydrate: vi.fn() }));

vi.mock('svelte', () => svelte);

import { startApp } from './startApp';

const App = (() => {}) as never;
const props = { initialPage: {} } as never;

describe('startApp', () => {
    afterEach(() => {
        vi.clearAllMocks();
    });

    it('hydrates server-rendered HTML instead of rendering the page a second time', () => {
        const el = document.createElement('div');
        el.dataset.serverRendered = 'true';

        startApp(el, App, props);

        expect(svelte.hydrate).toHaveBeenCalledWith(App, { target: el, props });
        expect(svelte.mount).not.toHaveBeenCalled();
    });

    it('mounts into an empty root when the page was not rendered by the server', () => {
        const el = document.createElement('div');

        startApp(el, App, props);

        expect(svelte.mount).toHaveBeenCalledWith(App, { target: el, props });
        expect(svelte.hydrate).not.toHaveBeenCalled();
    });

    it('does nothing without a root element', () => {
        startApp(null, App, props);

        expect(svelte.mount).not.toHaveBeenCalled();
        expect(svelte.hydrate).not.toHaveBeenCalled();
    });
});
