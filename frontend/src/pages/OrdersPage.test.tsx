import { beforeEach, describe, expect, it, vi } from 'vitest';
import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { OrdersPage } from './OrdersPage';
import { renderWithProviders } from '../test/render';
import { order, page, type FakeApi } from '../test/fake-api';
import { ApiError } from '../api/client';
import { api } from '../api/client';

vi.mock('../api/client', async (importOriginal) => {
  const actual = await importOriginal<typeof import('../api/client')>();
  const { createFakeApi: create } = await import('../test/fake-api');

  return { ...actual, api: create() };
});

const fakeApi = api as unknown as FakeApi;

describe('OrdersPage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    fakeApi.listOrders.mockResolvedValue(page([order]));
  });

  it('lists orders with their status and total', async () => {
    renderWithProviders(<OrdersPage />);

    expect(await screen.findByText('ORD-2026-0025')).toBeInTheDocument();
    expect(screen.getByText('Rana Khoury')).toBeInTheDocument();
    expect(screen.getByText('$5,883.00')).toBeInTheDocument();
    expect(screen.getByText('pending', { selector: 'span.badge' })).toBeInTheDocument();
  });

  it('asks the API for the selected status and returns to page one', async () => {
    renderWithProviders(<OrdersPage />);
    await screen.findByText('ORD-2026-0025');

    await userEvent.selectOptions(screen.getByLabelText('Filter by status'), 'paid');

    await waitFor(() => {
      expect(fakeApi.listOrders).toHaveBeenLastCalledWith({ status: 'paid', page: 1, perPage: 10 });
    });
  });

  it('shows the server error and offers a retry', async () => {
    fakeApi.listOrders.mockRejectedValueOnce(new ApiError(500, 'The API is not reachable.'));

    renderWithProviders(<OrdersPage />);

    const alert = await screen.findByRole('alert');
    expect(alert).toHaveTextContent('The API is not reachable.');
    expect(screen.getByRole('button', { name: 'Retry' })).toBeInTheDocument();
  });

  it('says so when a filter has no matches', async () => {
    fakeApi.listOrders.mockResolvedValue(page([]));

    renderWithProviders(<OrdersPage />);

    expect(await screen.findByText('No orders match this filter.')).toBeInTheDocument();
  });
});
