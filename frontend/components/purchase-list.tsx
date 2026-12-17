"use client";

import type { ReactNode } from "react";
import { Destacar, ResponsiveList, type ListColumn, type PageInfo } from "@/components/responsive-list";
import type { PurchaseFilters } from "@/lib/filters";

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

/** `destaque` são os filtros aplicados: o trecho que bate com a busca fica marcado. */
function criarColunas(destaque: PurchaseFilters): ListColumn<PurchaseRow>[] {
  return [
    {
      key: "code",
      title: "Código",
      role: "title",
      render: (row) => <Destacar texto={row.code} termo={destaque.reference_code} />,
    },
    {
      key: "customer",
      title: "Cliente",
      render: (row) => (
        <>
          <div>
            <Destacar texto={row.customer} termo={destaque.customer_name} />
          </div>
          <div className="item-lista-meta">
            <Destacar texto={row.email} termo={destaque.customer_email} />
          </div>
          <div className="item-lista-meta">
            <Destacar texto={row.cpf} termo={destaque.customer_cpf} cpf />
          </div>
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
}

export function PurchaseList({
  rows,
  carregando,
  emptyMessage,
  filters,
  destaque,
  pagination,
}: {
  rows: PurchaseRow[] | null;
  carregando: boolean;
  emptyMessage: string;
  filters: ReactNode;
  destaque: PurchaseFilters;
  pagination?: PageInfo;
}) {
  return (
    <div className="lista-rolavel">
      <ResponsiveList
        rows={rows}
        carregando={carregando}
        rowKey={(row) => row.code}
        columns={criarColunas(destaque)}
        emptyMessage={emptyMessage}
        contagem={{ singular: "compra encontrada", plural: "compras encontradas" }}
        filters={filters}
        pagination={pagination}
      />
    </div>
  );
}
