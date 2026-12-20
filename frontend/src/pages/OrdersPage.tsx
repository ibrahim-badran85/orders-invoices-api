import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useOrders } from '../api/queries';
import type { OrderStatus } from '../api/types';
import { ErrorBanner } from '../components/ErrorBanner';
import { Pagination } from '../components/Pagination';
import { StatusBadge } from '../components/StatusBadge';
import { formatDate, formatMoney } from '../lib/money';
import { orderTone } from '../lib/status';

const STATUSES: Array<OrderStatus | ''> = ['', 'draft', 'pending', 'paid', 'cancelled'];

export function OrdersPage() {
  const [status, setStatus] = useState<OrderStatus | ''>('');
  const [page, setPage] = useState(1);
  const orders = useOrders(status, page);

  return (
    <section>
      <div className="page-head">
        <div>
          <h1>Orders</h1>
          <p className="muted">Every order in the system, newest first.</p>
        </div>
        <Link className="button button-primary" to="/orders/new">
          New order
        </Link>
      </div>

      <div className="toolbar">
        <label className="field-inline">
          <span>Status</span>
          <select
            aria-label="Filter by status"
            value={status}
            onChange={(event) => {
              setStatus(event.target.value as OrderStatus | '');
              setPage(1);
            }}
          >
            {STATUSES.map((value) => (
              <option key={value} value={value}>
                {value === '' ? 'All statuses' : value}
              </option>
            ))}
          </select>
        </label>
      </div>

      <ErrorBanner error={orders.error} onRetry={() => void orders.refetch()} />

      {orders.isLoading && <p className="muted">Loading orders…</p>}

      {orders.data !== undefined && (
        <>
          <table className="table">
            <thead>
              <tr>
                <th>Number</th>
                <th>Customer</th>
                <th>Status</th>
                <th className="align-right">Total</th>
                <th>Created</th>
              </tr>
            </thead>
            <tbody>
              {orders.data.data.map((order) => (
                <tr key={order.id}>
                  <td>
                    <Link to={`/orders/${order.id}`}>{order.number}</Link>
                  </td>
                  <td>{order.customer?.name ?? `Customer #${order.customer_id}`}</td>
                  <td>
                    <StatusBadge label={order.status} tone={orderTone(order.status)} />
                  </td>
                  <td className="align-right">{formatMoney(order.total, order.currency)}</td>
                  <td className="muted">{formatDate(order.created_at)}</td>
                </tr>
              ))}
              {orders.data.data.length === 0 && (
                <tr>
                  <td colSpan={5} className="muted">
                    No orders match this filter.
                  </td>
                </tr>
              )}
            </tbody>
          </table>

          <Pagination
            page={orders.data.meta.current_page}
            lastPage={orders.data.meta.last_page}
            total={orders.data.meta.total}
            onChange={setPage}
          />
        </>
      )}
    </section>
  );
}
