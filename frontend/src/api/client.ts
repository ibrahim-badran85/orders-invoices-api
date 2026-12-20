import type { Customer, Invoice, Order, Paginated, Product, NewOrder } from './types';

/**
 * The API answers errors as { message, error? }, and validation errors as
 * { message, errors: { field: [messages] } }. Everything is normalised into
 * ApiError so components can show the server's own wording.
 */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
    readonly code?: string,
    readonly fieldErrors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

export interface ApiClient {
  listOrders(params: { status?: string; page?: number; perPage?: number }): Promise<Paginated<Order>>;
  getOrder(id: number): Promise<Order>;
  createOrder(order: NewOrder): Promise<Order>;
  placeOrder(id: number): Promise<Order>;
  cancelOrder(id: number): Promise<Order>;
  issueInvoice(orderId: number): Promise<Invoice>;
  payInvoice(invoiceId: number): Promise<Invoice>;
  voidInvoice(invoiceId: number): Promise<Invoice>;
  listCustomers(): Promise<Paginated<Customer>>;
  listProducts(): Promise<Paginated<Product>>;
}

type FetchLike = (input: string, init?: RequestInit) => Promise<Response>;

/** Single resources arrive wrapped as { data: {...} }; lists as { data: [...], meta }. */
interface Envelope<T> {
  data: T;
}

async function request<T>(fetchImpl: FetchLike, baseUrl: string, path: string, init?: RequestInit): Promise<T> {
  const response = await fetchImpl(`${baseUrl}${path}`, {
    ...init,
    headers: {
      Accept: 'application/json',
      ...(init?.body === undefined ? {} : { 'Content-Type': 'application/json' }),
      ...init?.headers,
    },
  });

  const text = await response.text();
  const body: unknown = text === '' ? null : JSON.parse(text);

  if (!response.ok) {
    const payload = (body ?? {}) as {
      message?: string;
      error?: string;
      errors?: Record<string, string[]>;
    };

    throw new ApiError(
      response.status,
      payload.message ?? `Request failed with status ${response.status}`,
      payload.error,
      payload.errors ?? {},
    );
  }

  return body as T;
}

export function createApiClient(baseUrl = '', fetchImpl: FetchLike = fetch): ApiClient {
  const call = <T>(path: string, init?: RequestInit) => request<T>(fetchImpl, baseUrl, path, init);
  const callOne = async <T>(path: string, init?: RequestInit): Promise<T> =>
    (await call<Envelope<T>>(path, init)).data;

  return {
    listOrders: ({ status, page = 1, perPage = 10 }) => {
      const query = new URLSearchParams({ page: String(page), per_page: String(perPage) });

      if (status !== undefined && status !== '') {
        query.set('status', status);
      }

      return call<Paginated<Order>>(`/api/orders?${query.toString()}`);
    },
    getOrder: (id) => callOne<Order>(`/api/orders/${id}`),
    createOrder: (order) => callOne<Order>('/api/orders', { method: 'POST', body: JSON.stringify(order) }),
    placeOrder: (id) => callOne<Order>(`/api/orders/${id}/place`, { method: 'POST' }),
    cancelOrder: (id) => callOne<Order>(`/api/orders/${id}/cancel`, { method: 'POST' }),
    issueInvoice: (orderId) => callOne<Invoice>(`/api/orders/${orderId}/invoice`, { method: 'POST' }),
    payInvoice: (invoiceId) => callOne<Invoice>(`/api/invoices/${invoiceId}/pay`, { method: 'POST' }),
    voidInvoice: (invoiceId) => callOne<Invoice>(`/api/invoices/${invoiceId}/void`, { method: 'POST' }),
    listCustomers: () => call<Paginated<Customer>>('/api/customers?per_page=100'),
    listProducts: () => call<Paginated<Product>>('/api/products'),
  };
}

export const api = createApiClient(import.meta.env.VITE_API_BASE_URL ?? '');
