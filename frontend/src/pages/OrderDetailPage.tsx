import { Link, useParams } from 'react-router-dom';
import {
  useCancelOrder,
  useIssueInvoice,
  useOrder,
  usePayInvoice,
  usePlaceOrder,
  useVoidInvoice,
} from '../api/queries';
import type { Invoice, Order } from '../api/types';
import { ErrorBanner } from '../components/ErrorBanner';
import { StatusBadge } from '../components/StatusBadge';
import { formatBasisPoints, formatDate, formatMoney } from '../lib/money';
import { invoiceTone, orderTone } from '../lib/status';

export function OrderDetailPage() {
  const params = useParams();
  const orderId = Number(params.orderId);

  const order = useOrder(orderId);

  if (order.isLoading) {
    return <p className="muted">Loading order…</p>;
  }

  if (order.error !== null && order.error !== undefined) {
    return <ErrorBanner error={order.error} onRetry={() => void order.refetch()} />;
  }

  if (order.data === undefined) {
    return null;
  }

  return <OrderDetail order={order.data} />;
}

function OrderDetail({ order }: { order: Order }) {
  const place = usePlaceOrder(order.id);
  const cancel = useCancelOrder(order.id);
  const invoice = useIssueInvoice(order.id);
  const pay = usePayInvoice(order.id);
  const voidInvoice = useVoidInvoice(order.id);

  const mutationError = place.error ?? cancel.error ?? invoice.error ?? pay.error ?? voidInvoice.error;
  const busy = place.isPending || cancel.isPending || invoice.isPending || pay.isPending || voidInvoice.isPending;

  return (
    <section>
      <div className="page-head">
        <div>
          <p className="breadcrumb">
            <Link to="/">Orders</Link> / {order.number}
          </p>
          <h1>
            {order.number} <StatusBadge label={order.status} tone={orderTone(order.status)} />
          </h1>
          <p className="muted">
            {order.customer?.name ?? `Customer #${order.customer_id}`}
            {order.customer?.company !== undefined && order.customer?.company !== null ? ` · ${order.customer.company}` : ''}
          </p>
        </div>
        <div className="actions">
          {order.status === 'draft' && (
            <button type="button" className="button button-primary" disabled={busy} onClick={() => place.mutate(order.id)}>
              Place order
            </button>
          )}
          {(order.status === 'draft' || order.status === 'pending') && (
            <button type="button" className="button" disabled={busy} onClick={() => cancel.mutate(order.id)}>
              Cancel order
            </button>
          )}
          {order.status === 'pending' && order.invoice === null && (
            <button type="button" className="button button-primary" disabled={busy} onClick={() => invoice.mutate(order.id)}>
              Issue invoice
            </button>
          )}
          {order.invoice?.status === 'issued' && (
            <>
              <button
                type="button"
                className="button button-primary"
                disabled={busy}
                onClick={() => pay.mutate(order.invoice?.id ?? 0)}
              >
                Mark invoice paid
              </button>
              <button
                type="button"
                className="button"
                disabled={busy}
                onClick={() => voidInvoice.mutate(order.invoice?.id ?? 0)}
              >
                Void invoice
              </button>
            </>
          )}
        </div>
      </div>

      <ErrorBanner error={mutationError} />

      <div className="grid">
        <div className="card">
          <h2>Line items</h2>
          <table className="table table-compact">
            <thead>
              <tr>
                <th>Description</th>
                <th className="align-right">Qty</th>
                <th className="align-right">Unit price</th>
                <th className="align-right">Amount</th>
              </tr>
            </thead>
            <tbody>
              {(order.items ?? []).map((item) => (
                <tr key={item.id}>
                  <td>{item.description}</td>
                  <td className="align-right">{item.quantity}</td>
                  <td className="align-right">{formatMoney(item.unit_price, order.currency)}</td>
                  <td className="align-right">{formatMoney(item.line_total, order.currency)}</td>
                </tr>
              ))}
            </tbody>
          </table>

          <dl className="totals">
            <div>
              <dt>Subtotal</dt>
              <dd>{formatMoney(order.subtotal, order.currency)}</dd>
            </div>
            <div>
              <dt>Tax ({formatBasisPoints(order.tax_rate_basis_points)})</dt>
              <dd>{formatMoney(order.tax, order.currency)}</dd>
            </div>
            <div className="totals-total">
              <dt>Total</dt>
              <dd>{formatMoney(order.total, order.currency)}</dd>
            </div>
          </dl>
        </div>

        <div className="stack">
          <div className="card">
            <h2>Details</h2>
            <dl className="facts">
              <div>
                <dt>Placed</dt>
                <dd>{formatDate(order.placed_at)}</dd>
              </div>
              <div>
                <dt>Created</dt>
                <dd>{formatDate(order.created_at)}</dd>
              </div>
              <div>
                <dt>Notes</dt>
                <dd>{order.notes ?? '—'}</dd>
              </div>
            </dl>
          </div>

          <InvoiceCard invoice={order.invoice ?? null} currency={order.currency} />
        </div>
      </div>
    </section>
  );
}

function InvoiceCard({ invoice, currency }: { invoice: Invoice | null; currency: string }) {
  if (invoice === null) {
    return (
      <div className="card">
        <h2>Invoice</h2>
        <p className="muted">No invoice yet. Place the order, then issue one.</p>
      </div>
    );
  }

  return (
    <div className="card">
      <h2>
        Invoice {invoice.number} <StatusBadge label={invoice.status} tone={invoiceTone(invoice.status)} />
      </h2>
      <dl className="facts">
        <div>
          <dt>Total</dt>
          <dd>{formatMoney(invoice.total, currency)}</dd>
        </div>
        <div>
          <dt>Issued</dt>
          <dd>{formatDate(invoice.issued_at)}</dd>
        </div>
        <div>
          <dt>Due</dt>
          <dd>{formatDate(invoice.due_at)}</dd>
        </div>
        <div>
          <dt>Paid</dt>
          <dd>{formatDate(invoice.paid_at)}</dd>
        </div>
      </dl>
    </div>
  );
}
