export type User = { name: string; email: string };

export type Customer = { name: string; email: string; cpf: string };

export type PurchaseProduct = { name: string; quantity: number; unit_price: number; total: number };

export type Purchase = {
  reference_code: string;
  amount: number;
  discount: number;
  purchased_at: string;
  notes: string | null;
  customer: Customer;
  products: PurchaseProduct[];
};

export type PaginationMeta = { current_page: number; per_page: number; total: number; last_page: number };

export type Paginated<T> = { data: T[]; meta: PaginationMeta };

export type Summary = {
  purchase_count: number;
  total_amount: number;
  average_amount: number;
  total_discount: number;
  average_discount: number;
  total_products_quantity: number;
  total_products_value: number;
  average_product_value: number;
};

export type CustomerTotals = {
  customer: Customer;
  purchase_count: number;
  total_amount: number;
  average_amount: number;
};

export type ProductTotals = {
  product: { name: string };
  quantity: number;
  purchase_count: number;
  total_amount: number;
  average_amount: number;
};
