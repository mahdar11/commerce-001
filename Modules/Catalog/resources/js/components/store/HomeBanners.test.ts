import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { StoreBanner } from '../../types';
import HomeBanners from './HomeBanners.svelte';

vi.mock('@inertiajs/svelte', async () => ({ Link: (await import('@/test/LinkStub.svelte')).default }));

const banners: StoreBanner[] = [
    { title: 'Pakaian wanita', image_url: '/storage/banners/a.webp', link_url: '/c/wanita' },
    { title: 'Pakaian pria', image_url: '/storage/banners/b.webp', link_url: '/c/pria' },
    { title: 'Mukena', image_url: '/storage/banners/c.webp', link_url: '/c/busana-muslim' },
];

describe('home banners', () => {
    afterEach(cleanup);

    it('lets mouse and keyboard users go to each banner with a dot, marking the one on screen', async () => {
        render(HomeBanners, { props: { banners } });
        const list = screen.getByRole('list');
        const scrollTo = vi.fn();
        list.scrollTo = scrollTo;

        const dots = within(screen.getByRole('group', { name: 'Pilih banner' })).getAllByRole('button');
        expect(dots.map((dot) => dot.getAttribute('aria-label'))).toEqual(['Banner 1 dari 3', 'Banner 2 dari 3', 'Banner 3 dari 3']);
        expect(dots[0].getAttribute('aria-current')).toBe('true');

        await fireEvent.click(dots[2]);

        expect(scrollTo).toHaveBeenCalledOnce();
        expect(dots[2].getAttribute('aria-current')).toBe('true');
        expect(dots[0].hasAttribute('aria-current')).toBe(false);
    });

    it('follows the banner the buyer swiped to', async () => {
        render(HomeBanners, { props: { banners } });
        const list = screen.getByRole('list');
        const items = within(list).getAllByRole('listitem');
        items.forEach((item, index) => Object.defineProperty(item, 'offsetLeft', { value: index * 500 }));

        list.scrollLeft = 980;
        await fireEvent.scroll(list);

        const dots = within(screen.getByRole('group', { name: 'Pilih banner' })).getAllByRole('button');
        expect(dots[2].getAttribute('aria-current')).toBe('true');
    });

    it('has no dots for a single banner', () => {
        render(HomeBanners, { props: { banners: banners.slice(0, 1) } });

        expect(screen.queryByRole('group', { name: 'Pilih banner' })).toBeNull();
        expect(screen.getByRole('link', { name: 'Pakaian wanita' }).getAttribute('href')).toBe('/c/wanita');
    });
});
