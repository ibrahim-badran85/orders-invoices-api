/**
 * The API sends money as decimal strings ("5883.00"), so the exact value
 * survives the wire. This is the only place a Number appears, and only to
 * format for display.
 */
export function formatMoney(amount: string, currency: string): string {
  const value = Number(amount);

  if (Number.isNaN(value)) {
    return `${amount} ${currency}`;
  }

  try {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(value);
  } catch {
    return `${value.toFixed(2)} ${currency}`;
  }
}

export function formatDate(value: string | null | undefined): string {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return '—';
  }

  return new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(date);
}

export function formatBasisPoints(basisPoints: number): string {
  return `${parseFloat((basisPoints / 100).toFixed(2))}%`;
}
