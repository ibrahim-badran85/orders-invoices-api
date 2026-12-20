import { describe, expect, it, vi } from 'vitest';
import { ApiError, createApiClient } from './client';
import { invoice, order, page } from '../test/fake-api';

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  });
}

describe('createApiClient', () => {
  it('asks for orders with the filter and pagination in the query string', async () => {
    const fetchImpl = vi.fn(async () => jsonResponse(page([order])));
    const client = createApiClient('', fetchImpl);

    await client.listOrders({ status: 'pending', page: 2, perPage: 5 });

    const [url] = fetchImpl.mock.calls[0] as unknown as [string];
    expect(url).toBe('/api/orders?page=2&per_page=5&status=pending');
  });

  it('omits the status parameter when no filter is set', async () => {
    const fetchImpl = vi.fn(async () => jsonResponse(page([order])));
    const client = createApiClient('http://localhost:8000', fetchImpl);

    await client.listOrders({ page: 1 });

    const [url] = fetchImpl.mock.calls[0] as unknown as [string];
    expect(url).toBe('http://localhost:8000/api/orders?page=1&per_page=10');
  });

  it('sends the order payload as JSON', async () => {
    const fetchImpl = vi.fn(async () => jsonResponse({ data: order }, 201));
    const client = createApiClient('', fetchImpl);

    await client.createOrder({
      customer_id: 1,
      items: [{ product_id: 1, quantity: 2 }],
      tax_rate_basis_points: 1100,
    });

    const [url, init] = fetchImpl.mock.calls[0] as unknown as [string, RequestInit];
    expect(url).toBe('/api/orders');
    expect(init.method).toBe('POST');
    expect(init.body).toBe('{"customer_id":1,"items":[{"product_id":1,"quantity":2}],"tax_rate_basis_points":1100}');
  });

  it('unwraps the data envelope the API puts around a single order', async () => {
    const fetchImpl = vi.fn(async () => jsonResponse({ data: order }));
    const client = createApiClient('', fetchImpl);

    const result = await client.getOrder(25);

    expect(result.number).toBe('ORD-2026-0025');
    expect(result.customer?.name).toBe('Rana Khoury');
    expect(result.items).toHaveLength(2);
  });

  it('unwraps the data envelope on every write endpoint too', async () => {
    const fetchImpl = vi.fn(async (input: string) =>
      jsonResponse({ data: input.includes('/invoices/') || input.endsWith('/invoice') ? invoice : order }),
    );
    const client = createApiClient('', fetchImpl);

    await expect(client.createOrder({ customer_id: 1, items: [], tax_rate_basis_points: 0 })).resolves.toMatchObject({
      number: 'ORD-2026-0025',
    });
    await expect(client.placeOrder(25)).resolves.toMatchObject({ number: 'ORD-2026-0025' });
    await expect(client.cancelOrder(25)).resolves.toMatchObject({ number: 'ORD-2026-0025' });
    await expect(client.issueInvoice(25)).resolves.toMatchObject({ number: 'INV-2026-0014' });
    await expect(client.payInvoice(14)).resolves.toMatchObject({ number: 'INV-2026-0014' });
    await expect(client.voidInvoice(14)).resolves.toMatchObject({ number: 'INV-2026-0014' });
  });

  it('keeps the pagination meta beside the rows', async () => {
    const fetchImpl = vi.fn(async () =>
      jsonResponse({
        data: [order],
        links: { next: 'http://localhost/api/orders?page=3' },
        meta: { current_page: 2, last_page: 5, per_page: 10, total: 42 },
      }),
    );
    const client = createApiClient('', fetchImpl);

    const result = await client.listOrders({ page: 2 });

    expect(result.data).toHaveLength(1);
    expect(result.meta.last_page).toBe(5);
    expect(result.meta.total).toBe(42);
  });

  it('turns a 409 into an ApiError carrying the server code and message', async () => {
    const fetchImpl = vi.fn(async () =>
      jsonResponse({ message: 'Order ORD-2026-0025 already has an invoice.', error: 'order_already_invoiced' }, 409),
    );
    const client = createApiClient('', fetchImpl);

    await expect(client.issueInvoice(25)).rejects.toMatchObject({
      status: 409,
      code: 'order_already_invoiced',
      message: 'Order ORD-2026-0025 already has an invoice.',
    });
  });

  it('keeps field errors from a 422 so the form can show them', async () => {
    const fetchImpl = vi.fn(async () =>
      jsonResponse(
        {
          message: 'The items field is required.',
          errors: { items: ['The items field is required.'] },
        },
        422,
      ),
    );
    const client = createApiClient('', fetchImpl);

    await expect(client.createOrder({ customer_id: 1, items: [], tax_rate_basis_points: 0 })).rejects.toSatisfy(
      (error: unknown) =>
        error instanceof ApiError && error.fieldErrors.items?.[0] === 'The items field is required.',
    );
  });
});
