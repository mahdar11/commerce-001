import { expect, it } from 'vitest';
import { voucherBenefit } from './benefit';

const normalize = (text: string) => text.replace(/\s/g, ' ');

it('describes what a voucher gives', () => {
    expect(normalize(voucherBenefit({ type: 'fixed', value: 20000, max_discount: null }))).toBe('Rp 20.000');
    expect(normalize(voucherBenefit({ type: 'percent', value: 10, max_discount: null }))).toBe('10%');
    expect(normalize(voucherBenefit({ type: 'percent', value: 10, max_discount: 25000 }))).toBe('10%, maks. Rp 25.000');
});
