import { vi } from 'vitest';
import type { ApiClient } from '../api/client';
import type { Customer, Invoice, Order, Paginated, Product } from '../api/types';

export const customer: Customer = {
  id: 1,
  name: 'Rana Khoury',
  email: 'rana.khoury@cedarandco.com',
  phone: '+961 1 336 220',
  company: 'Cedar & Co',
  orders_count: 3,
  created_at: '2026-12-20T08:41:16+00:00',
};

export const product: Product = {
  id: 1,
  sku: 'API-INT-01',
  name: 'API integration package',
  unit_price: '2500.00',
  currency: 'USD',
  is_active: true,
};

export const invoice: Invoice = {
  id: 14,
  number: 'INV-2026-0014',
  status: 'issued',
  order_id: 25,
  currency: 'USD',
  subtotal: '5300.00',
  tax: '583.00',
  total: '5883.00',
  issued_at: '2026-12-20T08:41:19+00:00',
  due_at: '2027-01-19T08:41:19+00:00',
  paid_at: null,
  voided_at: null,
};

export const order: Order = {
  id: 25,
  number: 'ORD-2026-0025',
  status: 'pending',
  customer_id: 1,
  currency: 'USD',
  subtotal: '5300.00',
  tax: '583.00',
  total: '5883.00',
  tax_rate_basis_points: 1100,
  notes: 'Deliver by end of month.',
  placed_at: '2026-12-20T08:41:19+00:00',
  created_at: '2026-12-20T08:41:19+00:00',
  customer,
  items: [
    {
      id: 46,
      position: 1,
      product_id: 1,
      description: 'API integration package',
      quantity: 2,
      unit_price: '2500.00',
      line_total: '5000.00',
    },
    {
      id: 47,
      position: 2,
      product_id: 6,
      description: 'Developer training workshop (per seat)',
      quantity: 1,
      unit_price: '300.00',
      line_total: '300.00',
    },
  ],
  invoice: null,
};

export function page<T>(data: T[], overrides: Partial<Paginated<T>['meta']> = {}): Paginated<T> {
  return {
    data,
    meta: { current_page: 1, last_page: 1, per_page: 10, total: data.length, ...overrides },
  };
}

export function createFakeApi() {
  return {
    listOrders: vi.fn(async () => page([order])),
    getOrder: vi.fn(async () => order),
    createOrder: vi.fn(async () => order),
    placeOrder: vi.fn(async () => ({ ...order, status: 'pending' as const })),
    cancelOrder: vi.fn(async () => ({ ...order, status: 'cancelled' as const })),
    issueInvoice: vi.fn(async () => invoice),
    payInvoice: vi.fn(async () => ({ ...invoice, status: 'paid' as const })),
    voidInvoice: vi.fn(async () => ({ ...invoice, status: 'void' as const })),
    listCustomers: vi.fn(async () => page([customer])),
    listProducts: vi.fn(async () => page([product])),
  } satisfies ApiClient;
}

export type FakeApi = ReturnType<typeof createFakeApi>;
