"use client";

import { ResponsiveList, type ListColumn, type PageInfo } from "@/components/responsive-list";

/* Totais do Dashboard: valores formatados no servidor e paginação feita pela API. */

export type CustomerTotalRow = {
  key: string;
  name: string;
  email: string;
  cpf: string;
  purchases: string;
  total: string;
  average: string;
};

export type ProductTotalRow = {
  key: string;
  name: string;
  quantity: string;
  purchases: string;
  total: string;
  average: string;
};

const CUSTOMER_COLUMNS: ListColumn<CustomerTotalRow>[] = [
  { key: "name", title: "Cliente", role: "title", render: (row) => row.name },
  { key: "email", title: "E-mail", render: (row) => row.email, secondary: true },
  { key: "cpf", title: "CPF", render: (row) => row.cpf, secondary: true },
  { key: "purchases", title: "Compras", align: "right", render: (row) => row.purchases },
  { key: "total", title: "Total", align: "right", render: (row) => row.total },
  { key: "average", title: "Média por compra", align: "right", render: (row) => row.average },
];

const PRODUCT_COLUMNS: ListColumn<ProductTotalRow>[] = [
  { key: "name", title: "Produto", role: "title", render: (row) => row.name },
  { key: "quantity", title: "Quantidade", align: "right", render: (row) => row.quantity },
  { key: "purchases", title: "Compras", align: "right", render: (row) => row.purchases },
  { key: "total", title: "Total", align: "right", render: (row) => row.total },
  { key: "average", title: "Média por compra", align: "right", render: (row) => row.average },
];

export function CustomerTotalsTable({ rows, pagination }: { rows: CustomerTotalRow[]; pagination: PageInfo }) {
  return (
    <ResponsiveList
      rows={rows}
      pagination={pagination}
      rowKey={(row) => row.key}
      columns={CUSTOMER_COLUMNS}
      emptyMessage="Nenhuma compra no período."
      itemName="clientes"
    />
  );
}

export function ProductTotalsTable({ rows, pagination }: { rows: ProductTotalRow[]; pagination: PageInfo }) {
  return (
    <ResponsiveList
      rows={rows}
      pagination={pagination}
      rowKey={(row) => row.key}
      columns={PRODUCT_COLUMNS}
      emptyMessage="Nenhuma compra no período."
      itemName="produtos"
    />
  );
}
