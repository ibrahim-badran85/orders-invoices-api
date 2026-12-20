import { useCustomers } from '../api/queries';
import { ErrorBanner } from '../components/ErrorBanner';

export function CustomersPage() {
  const customers = useCustomers();

  return (
    <section>
      <div className="page-head">
        <div>
          <h1>Customers</h1>
          <p className="muted">Everyone who has been billed, with their order count.</p>
        </div>
      </div>

      <ErrorBanner error={customers.error} onRetry={() => void customers.refetch()} />

      {customers.isLoading && <p className="muted">Loading customers…</p>}

      {customers.data !== undefined && (
        <table className="table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Company</th>
              <th>Email</th>
              <th className="align-right">Orders</th>
            </tr>
          </thead>
          <tbody>
            {customers.data.data.map((customer) => (
              <tr key={customer.id}>
                <td>{customer.name}</td>
                <td>{customer.company ?? '—'}</td>
                <td className="muted">{customer.email}</td>
                <td className="align-right">{customer.orders_count ?? 0}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </section>
  );
}
