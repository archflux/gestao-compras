"use client";

import type { ReactNode } from "react";
import { ResponsiveList, type ListColumn, type PageInfo } from "@/components/responsive-list";

/* Dados chegam já formatados (datas, valores, CPF). Componentes client não recebem funções de página. */

export type PurchaseRow = {
  code: string;
  customer: string;
  email: string;
  cpf: string;
  date: string;
  amount: string;
  discount: string;
  /** Uma linha por produto, ex.: "2 × Camiseta (R$ 160,00)". */
  products: string[];
  notes: string;
};

const COLUMNS: ListColumn<PurchaseRow>[] = [
  { key: "code", title: "Código", role: "title", render: (row) => row.code },
  {
    key: "customer",
    title: "Cliente",
    render: (row) => (
      <>
        <div>{row.customer}</div>
        <div className="item-lista-meta">{row.email}</div>
        <div className="item-lista-meta">{row.cpf}</div>
      </>
    ),
  },
  { key: "date", title: "Data", render: (row) => row.date },
  { key: "amount", title: "Valor", align: "right", render: (row) => row.amount },
  { key: "discount", title: "Desconto", align: "right", render: (row) => row.discount },
  {
    key: "products",
    title: "Produtos",
    render: (row) => row.products.map((line, index) => <div key={index}>{line}</div>),
  },
  { key: "notes", title: "Observações", render: (row) => row.notes },
];

export function PurchaseList({
  rows,
  carregando,
  emptyMessage,
  filters,
  pagination,
}: {
  rows: PurchaseRow[] | null;
  carregando: boolean;
  emptyMessage: string;
  filters: ReactNode;
  pagination?: PageInfo;
}) {
  return (
    <div className="lista-rolavel">
      <ResponsiveList
        rows={rows}
        carregando={carregando}
        rowKey={(row) => row.code}
        columns={COLUMNS}
        emptyMessage={emptyMessage}
        contagem={{ singular: "compra encontrada", plural: "compras encontradas" }}
        filters={filters}
        pagination={pagination}
      />
    </div>
  );
}
