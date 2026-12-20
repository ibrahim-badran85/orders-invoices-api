import { beforeEach, describe, expect, it, vi } from 'vitest';
import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { Route, Routes } from 'react-router-dom';
import { NewOrderPage } from './NewOrderPage';
import { renderWithProviders } from '../test/render';
import { order, type FakeApi } from '../test/fake-api';
import { api } from '../api/client';

vi.mock('../api/client', async (importOriginal) => {
  const actual = await importOriginal<typeof import('../api/client')>();
  const { createFakeApi: create } = await import('../test/fake-api');

  return { ...actual, api: create() };
});

const fakeApi = api as unknown as FakeApi;

function renderNewOrder() {
  return renderWithProviders(
    <Routes>
      <Route path="/orders/new" element={<NewOrderPage />} />
      <Route path="/orders/:orderId" element={<p>order detail</p>} />
    </Routes>,
    '/orders/new',
  );
}

describe('NewOrderPage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    fakeApi.createOrder.mockResolvedValue(order);
  });

  it('refuses to submit without a customer', async () => {
    renderNewOrder();
    await screen.findByLabelText('Customer');

    await userEvent.click(screen.getByRole('button', { name: 'Create order' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('Choose a customer first.');
    expect(fakeApi.createOrder).not.toHaveBeenCalled();
  });

  it('sends the order the server expects and moves to the new order', async () => {
    renderNewOrder();

    await screen.findByRole('option', { name: /Rana Khoury/ });
    await userEvent.selectOptions(screen.getByLabelText('Customer'), '1');

    await screen.findByRole('option', { name: /API integration package/ });
    await userEvent.selectOptions(screen.getByLabelText('Product for line 1'), '1');

    await userEvent.clear(screen.getByLabelText('Quantity for line 1'));
    await userEvent.type(screen.getByLabelText('Quantity for line 1'), '2');
    await userEvent.click(screen.getByRole('button', { name: 'Create order' }));

    expect(await screen.findByText('order detail')).toBeInTheDocument();
    expect(fakeApi.createOrder).toHaveBeenCalledWith({
      customer_id: 1,
      items: [{ product_id: 1, quantity: 2 }],
      tax_rate_basis_points: 1100,
    });
  });

  it('previews the totals before anything is saved', async () => {
    renderNewOrder();

    await screen.findByRole('option', { name: /Rana Khoury/ });
    await userEvent.selectOptions(screen.getByLabelText('Customer'), '1');

    await screen.findByRole('option', { name: /API integration package/ });
    await userEvent.selectOptions(screen.getByLabelText('Product for line 1'), '1');

    expect(screen.getByText('$2,500.00')).toBeInTheDocument();
    expect(screen.getByText('$2,775.00')).toBeInTheDocument();
  });
});
