import type { InvoiceStatus, OrderStatus } from '../api/types';

export type Tone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

export function orderTone(status: OrderStatus): Tone {
  switch (status) {
    case 'draft':
      return 'neutral';
    case 'pending':
      return 'warning';
    case 'paid':
      return 'success';
    case 'cancelled':
      return 'danger';
  }
}

export function invoiceTone(status: InvoiceStatus): Tone {
  switch (status) {
    case 'issued':
      return 'info';
    case 'paid':
      return 'success';
    case 'void':
      return 'danger';
  }
}
