import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it } from 'vitest';
import SalesChart from './SalesChart.svelte';

const normalize = (text: string | null | undefined) => (text ?? '').replace(/\s+/g, ' ').trim();

const props = {
    bucket: 'day' as const,
    series: [
        { date: '2026-12-08', orders: 1, net: 150000 },
        { date: '2026-12-09', orders: 0, net: 0 },
        { date: '2026-12-10', orders: 2, net: 300000 },
    ],
};

describe('sales chart', () => {
    afterEach(() => cleanup());

    it('draws a bar per day, scaled to the axis', () => {
        render(SalesChart, { props });

        const bars = screen.getAllByRole('button');
        expect(bars.map((bar) => normalize(bar.getAttribute('aria-label')))).toEqual(['8 Des: Rp 150.000, 1 pesanan', '9 Des: Rp 0, 0 pesanan', '10 Des: Rp 300.000, 2 pesanan']);
        expect(bars.map((bar) => (bar.querySelector('[data-bar]') as HTMLElement).style.height)).toEqual(['50%', '0%', '100%']);
    });

    it('shows the details of a bar on hover and on keyboard focus', async () => {
        render(SalesChart, { props });
        const [first, , last] = screen.getAllByRole('button');

        await fireEvent.pointerEnter(last!);
        expect(normalize(screen.getByTestId('chart-tooltip').textContent)).toBe('Rp 300.000 10 Des · 2 pesanan');
        await fireEvent.pointerLeave(last!);
        expect(screen.queryByTestId('chart-tooltip')).toBeNull();

        await fireEvent.focus(first!);
        expect(normalize(screen.getByTestId('chart-tooltip').textContent)).toContain('Rp 150.000');
    });

    it('is one tab stop; arrow keys move along the bars', async () => {
        render(SalesChart, { props });
        const bars = screen.getAllByRole('button');
        expect(bars.map((bar) => bar.tabIndex)).toEqual([-1, -1, 0]);

        bars[2]!.focus();
        await fireEvent.keyDown(bars[2]!, { key: 'ArrowLeft' });

        expect(document.activeElement).toBe(bars[1]);
        expect(bars.map((bar) => bar.tabIndex)).toEqual([-1, 0, -1]);
    });

    it('has the same numbers in a table', () => {
        render(SalesChart, { props });

        const rows = within(screen.getByRole('table', { hidden: true })).getAllByRole('row', { hidden: true });
        expect(rows).toHaveLength(4);
        expect(within(rows[3]!).getAllByRole('cell', { hidden: true }).map((cell) => normalize(cell.textContent))).toEqual(['10 Des', '2', 'Rp 300.000']);
    });

    it('says so when nothing was sold', () => {
        render(SalesChart, { props: { bucket: 'day', series: [{ date: '2026-12-10', orders: 0, net: 0 }] } });

        expect(screen.getByText('Belum ada penjualan pada periode ini.')).toBeTruthy();
    });
});
