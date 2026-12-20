export type OrderStatus = 'draft' | 'pending' | 'paid' | 'cancelled';
export type InvoiceStatus = 'issued' | 'paid' | 'void';

export interface Customer {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  company: string | null;
  orders_count?: number;
  created_at: string | null;
}

export interface Product {
  id: number;
  sku: string;
  name: string;
  unit_price: string;
  currency: string;
  is_active: boolean;
}

export interface OrderItem {
  id: number;
  position: number;
  product_id: number | null;
  description: string;
  quantity: number;
  unit_price: string;
  line_total: string;
}

export interface Invoice {
  id: number;
  number: string;
  status: InvoiceStatus;
  order_id: number;
  currency: string;
  subtotal: string;
  tax: string;
  total: string;
  issued_at: string | null;
  due_at: string | null;
  paid_at: string | null;
  voided_at: string | null;
}

export interface Order {
  id: number;
  number: string;
  status: OrderStatus;
  customer_id: number;
  currency: string;
  subtotal: string;
  tax: string;
  total: string;
  tax_rate_basis_points: number;
  notes: string | null;
  placed_at: string | null;
  created_at: string | null;
  customer?: Customer;
  items?: OrderItem[];
  invoice?: Invoice | null;
}

export interface Paginated<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

export interface NewOrderLine {
  product_id: number;
  quantity: number;
}

export interface NewOrder {
  customer_id: number;
  items: NewOrderLine[];
  tax_rate_basis_points: number;
  notes?: string;
}
