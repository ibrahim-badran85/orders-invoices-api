import { Route, Routes } from 'react-router-dom';
import { Layout } from './components/Layout';
import { CustomersPage } from './pages/CustomersPage';
import { NewOrderPage } from './pages/NewOrderPage';
import { OrderDetailPage } from './pages/OrderDetailPage';
import { OrdersPage } from './pages/OrdersPage';

export function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<OrdersPage />} />
        <Route path="orders/new" element={<NewOrderPage />} />
        <Route path="orders/:orderId" element={<OrderDetailPage />} />
        <Route path="customers" element={<CustomersPage />} />
        <Route
          path="*"
          element={
            <section>
              <h1>Page not found</h1>
              <p className="muted">That page does not exist in this dashboard.</p>
            </section>
          }
        />
      </Route>
    </Routes>
  );
}
