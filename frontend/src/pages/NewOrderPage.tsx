import { useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useCreateOrder, useCustomers, useProducts } from '../api/queries';
import { ErrorBanner } from '../components/ErrorBanner';
import { formatMoney } from '../lib/money';

interface LineDraft {
  productId: number | '';
  quantity: number;
}

export function NewOrderPage() {
  const navigate = useNavigate();
  const customers = useCustomers();
  const products = useProducts();
  const createOrder = useCreateOrder();

  const [customerId, setCustomerId] = useState<number | ''>('');
  const [lines, setLines] = useState<LineDraft[]>([{ productId: '', quantity: 1 }]);
  const [taxPercent, setTaxPercent] = useState('11');
  const [notes, setNotes] = useState('');
  const [localError, setLocalError] = useState<string | null>(null);

  const catalogue = products.data?.data ?? [];

  // A live preview of what the server will compute, so the user is not guessing.
  const preview = useMemo(() => {
    const subtotal = lines.reduce((sum, line) => {
      const product = catalogue.find((candidate) => candidate.id === line.productId);

      if (product === undefined) {
        return sum;
      }

      return sum + Math.round(Number(product.unit_price) * 100) * line.quantity;
    }, 0);

    const rate = Number(taxPercent);
    const tax = Number.isFinite(rate) ? Math.round((subtotal * Math.round(rate * 100)) / 10_000) : 0;

    return { subtotal, tax, total: subtotal + tax };
  }, [lines, catalogue, taxPercent]);

  const submit = (event: React.FormEvent) => {
    event.preventDefault();
    setLocalError(null);

    if (customerId === '') {
      setLocalError('Choose a customer first.');
      return;
    }

    const items = lines
      .filter((line): line is { productId: number; quantity: number } => line.productId !== '')
      .map((line) => ({ product_id: line.productId, quantity: line.quantity }));

    if (items.length === 0) {
      setLocalError('Add at least one product line.');
      return;
    }

    createOrder.mutate(
      {
        customer_id: customerId,
        items,
        tax_rate_basis_points: Math.round(Number(taxPercent) * 100),
        ...(notes.trim() === '' ? {} : { notes: notes.trim() }),
      },
      {
        onSuccess: (order) => {
          navigate(`/orders/${order.id}`);
        },
      },
    );
  };

  return (
    <section>
      <div className="page-head">
        <div>
          <p className="breadcrumb">
            <Link to="/">Orders</Link> / New order
          </p>
          <h1>New order</h1>
          <p className="muted">Totals are calculated by the API, not by this form.</p>
        </div>
      </div>

      <ErrorBanner error={createOrder.error ?? (localError === null ? null : new Error(localError))} />

      <form className="card form" onSubmit={submit}>
        <label className="field">
          <span>Customer</span>
          <select
            aria-label="Customer"
            value={customerId}
            onChange={(event) => setCustomerId(event.target.value === '' ? '' : Number(event.target.value))}
          >
            <option value="">Choose a customer…</option>
            {(customers.data?.data ?? []).map((customer) => (
              <option key={customer.id} value={customer.id}>
                {customer.name}
                {customer.company !== null ? ` — ${customer.company}` : ''}
              </option>
            ))}
          </select>
        </label>

        <fieldset className="lines">
          <legend>Products</legend>
          {lines.map((line, index) => (
            <div className="line" key={index}>
              <select
                aria-label={`Product for line ${index + 1}`}
                value={line.productId}
                onChange={(event) => {
                  const value = event.target.value === '' ? '' : Number(event.target.value);
                  setLines((current) => current.map((item, position) => (position === index ? { ...item, productId: value } : item)));
                }}
              >
                <option value="">Choose a product…</option>
                {catalogue.map((product) => (
                  <option key={product.id} value={product.id}>
                    {product.name} — {formatMoney(product.unit_price, product.currency)}
                  </option>
                ))}
              </select>

              <input
                aria-label={`Quantity for line ${index + 1}`}
                type="number"
                min={1}
                max={1000}
                value={line.quantity}
                onChange={(event) => {
                  const quantity = Number(event.target.value);
                  setLines((current) =>
                    current.map((item, position) => (position === index ? { ...item, quantity } : item)),
                  );
                }}
              />

              <button
                type="button"
                className="button button-ghost"
                onClick={() => setLines((current) => current.filter((_, position) => position !== index))}
                disabled={lines.length === 1}
              >
                Remove
              </button>
            </div>
          ))}

          <button
            type="button"
            className="button add-line"
            onClick={() => setLines((current) => [...current, { productId: '', quantity: 1 }])}
          >
            Add line
          </button>
        </fieldset>

        <div className="form-row">
          <label className="field">
            <span>Tax rate (%)</span>
            <input
              aria-label="Tax rate"
              type="number"
              min={0}
              max={100}
              step="0.01"
              value={taxPercent}
              onChange={(event) => setTaxPercent(event.target.value)}
            />
          </label>

          <label className="field field-grow">
            <span>Notes</span>
            <input
              aria-label="Notes"
              type="text"
              maxLength={1000}
              placeholder="Optional"
              value={notes}
              onChange={(event) => setNotes(event.target.value)}
            />
          </label>
        </div>

        <dl className="totals totals-preview">
          <div>
            <dt>Subtotal</dt>
            <dd>{formatMoney((preview.subtotal / 100).toFixed(2), 'USD')}</dd>
          </div>
          <div>
            <dt>Tax</dt>
            <dd>{formatMoney((preview.tax / 100).toFixed(2), 'USD')}</dd>
          </div>
          <div className="totals-total">
            <dt>Total</dt>
            <dd>{formatMoney((preview.total / 100).toFixed(2), 'USD')}</dd>
          </div>
        </dl>

        <div className="actions">
          <button type="submit" className="button button-primary" disabled={createOrder.isPending}>
            {createOrder.isPending ? 'Creating…' : 'Create order'}
          </button>
          <Link className="button button-ghost" to="/">
            Cancel
          </Link>
        </div>
      </form>
    </section>
  );
}
