import { NavLink, Outlet } from 'react-router-dom';

export function Layout() {
  return (
    <div className="app">
      <header className="topbar">
        <div className="brand">
          <span className="brand-mark">OI</span>
          <span className="brand-name">Orders &amp; Invoices</span>
        </div>
        <nav className="nav" aria-label="Main">
          <NavLink to="/" end>
            Orders
          </NavLink>
          <NavLink to="/orders/new">New order</NavLink>
          <NavLink to="/customers">Customers</NavLink>
        </nav>
      </header>
      <main className="content">
        <Outlet />
      </main>
      <footer className="footer">
        Laravel API and React dashboard, same repository. See the README for the endpoint list.
      </footer>
    </div>
  );
}
