import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from './client';
import type { NewOrder, Order } from './types';

export const orderKeys = {
  list: (status: string, page: number) => ['orders', { status, page }] as const,
  detail: (id: number) => ['order', id] as const,
};

export function useOrders(status: string, page: number) {
  return useQuery({
    queryKey: orderKeys.list(status, page),
    queryFn: () => api.listOrders({ status, page, perPage: 10 }),
  });
}

export function useOrder(id: number) {
  return useQuery({
    queryKey: orderKeys.detail(id),
    queryFn: () => api.getOrder(id),
  });
}

export function useCustomers() {
  return useQuery({ queryKey: ['customers'], queryFn: () => api.listCustomers() });
}

export function useProducts() {
  return useQuery({ queryKey: ['products'], queryFn: () => api.listProducts() });
}

/**
 * Every write invalidates the lists and the detail it touched, so the UI always
 * shows what the server actually stored rather than what we hoped it did.
 */
function useOrderMutation<TArgs>(mutationFn: (args: TArgs) => Promise<unknown>, orderId?: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn,
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['orders'] });

      if (orderId !== undefined) {
        await queryClient.invalidateQueries({ queryKey: orderKeys.detail(orderId) });
      }
    },
  });
}

export function usePlaceOrder(orderId: number) {
  return useOrderMutation((id: number) => api.placeOrder(id), orderId);
}

export function useCancelOrder(orderId: number) {
  return useOrderMutation((id: number) => api.cancelOrder(id), orderId);
}

export function useIssueInvoice(orderId: number) {
  return useOrderMutation((id: number) => api.issueInvoice(id), orderId);
}

export function usePayInvoice(orderId: number) {
  return useOrderMutation((invoiceId: number) => api.payInvoice(invoiceId), orderId);
}

export function useVoidInvoice(orderId: number) {
  return useOrderMutation((invoiceId: number) => api.voidInvoice(invoiceId), orderId);
}

export function useCreateOrder() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (order: NewOrder) => api.createOrder(order),
    onSuccess: async (created: Order) => {
      await queryClient.invalidateQueries({ queryKey: ['orders'] });
      queryClient.setQueryData(orderKeys.detail(created.id), created);
    },
  });
}
