import { describe, expect, it } from 'vitest';
import { formatBasisPoints, formatDate, formatMoney } from './money';

describe('formatMoney', () => {
  it('formats decimal strings as currency', () => {
    expect(formatMoney('5883.00', 'USD')).toBe('$5,883.00');
    expect(formatMoney('0.00', 'USD')).toBe('$0.00');
  });

  it('falls back to a plain string when Intl rejects the currency code', () => {
    expect(formatMoney('10.00', 'ZZZZ')).toBe('10.00 ZZZZ');
  });
});

describe('formatBasisPoints', () => {
  it('renders whole and fractional rates', () => {
    expect(formatBasisPoints(1100)).toBe('11%');
    expect(formatBasisPoints(1950)).toBe('19.5%');
    expect(formatBasisPoints(0)).toBe('0%');
  });
});

describe('formatDate', () => {
  it('shows a dash for null', () => {
    expect(formatDate(null)).toBe('—');
  });

  it('formats ISO timestamps', () => {
    expect(formatDate('2026-12-20T08:41:19+00:00')).toBe('20 Dec 2026');
  });

  it('shows a dash for a missing or unparseable timestamp instead of throwing', () => {
    expect(formatDate(undefined)).toBe('—');
    expect(formatDate('not-a-date')).toBe('—');
  });
});
