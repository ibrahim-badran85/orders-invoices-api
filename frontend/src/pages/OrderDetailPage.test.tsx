import { beforeEach, describe, expect, it, vi } from 'vitest';
import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { Route, Routes } from 'react-router-dom';
import { OrderDetailPage } from './OrderDetailPage';
import { renderWithProviders } from '../test/render';
import { invoice, order, type FakeApi } from '../test/fake-api';
import { ApiError, api } from '../api/client';

vi.mock('../api/client', async (importOriginal) => {
  const actual = await importOriginal<typeof import('../api/client')>();
  const { createFakeApi: create } = await import('../test/fake-api');

  return { ...actual, api: create() };
});

const fakeApi = api as unknown as FakeApi;

function renderDetail() {
  return renderWithProviders(
    <Routes>
      <Route path="/orders/:orderId" element={<OrderDetailPage />} />
    </Routes>,
    '/orders/25',
  );
}

describe('OrderDetailPage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    fakeApi.getOrder.mockResolvedValue(order);
  });

  it('shows the line items, the totals and the customer', async () => {
    renderDetail();

    expect(await screen.findByText('ORD-2026-0025')).toBeInTheDocument();
    expect(screen.getByText('API integration package')).toBeInTheDocument();
    expect(screen.getByText('$5,000.00')).toBeInTheDocument();
    expect(screen.getByText('Tax (11%)')).toBeInTheDocument();
    expect(screen.getByText('$5,883.00')).toBeInTheDocument();
  });

  it('issues an invoice for a pending order', async () => {
    renderDetail();

    await userEvent.click(await screen.findByRole('button', { name: 'Issue invoice' }));

    expect(fakeApi.issueInvoice).toHaveBeenCalledWith(25);
  });

  it('shows the API conflict message when the order already has an invoice', async () => {
    fakeApi.issueInvoice.mockRejectedValue(
      new ApiError(409, 'Order ORD-2026-0025 already has an invoice.', 'order_already_invoiced'),
    );

    renderDetail();
    await userEvent.click(await screen.findByRole('button', { name: 'Issue invoice' }));

    const alert = await screen.findByRole('alert');
    expect(alert).toHaveTextContent('Order ORD-2026-0025 already has an invoice.');
  });

  it('offers payment and voiding once an invoice is issued', async () => {
    fakeApi.getOrder.mockResolvedValue({ ...order, invoice });

    renderDetail();

    await userEvent.click(await screen.findByRole('button', { name: 'Mark invoice paid' }));
    expect(fakeApi.payInvoice).toHaveBeenCalledWith(14);

    await userEvent.click(screen.getByRole('button', { name: 'Void invoice' }));
    expect(fakeApi.voidInvoice).toHaveBeenCalledWith(14);
  });

  it('tells the user there is no invoice yet', async () => {
    renderDetail();

    expect(await screen.findByText('No invoice yet. Place the order, then issue one.')).toBeInTheDocument();
  });
});
