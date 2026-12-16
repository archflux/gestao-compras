import Link from "next/link";
import { Button } from "antd";
import { PurchaseFilters } from "@/components/purchase-filters";
import { PurchaseList, type PurchaseRow } from "@/components/purchase-list";
import { Notice, Page, Panel } from "@/components/ui";
import { ApiError, apiFetch } from "@/lib/api/client";
import type { Paginated, Purchase } from "@/lib/api/types";
import {
  ignoredFiltersMessage,
  readPage,
  readPurchaseFilters,
  toApiQuery,
  toUrlQuery,
  type SearchParams,
} from "@/lib/filters";
import { formatBRL, formatCpf, formatDateTime } from "@/lib/format";

function toRow(purchase: Purchase): PurchaseRow {
  return {
    code: purchase.reference_code,
    customer: purchase.customer.name,
    email: purchase.customer.email,
    cpf: formatCpf(purchase.customer.cpf),
    date: formatDateTime(purchase.purchased_at),
    amount: formatBRL(purchase.amount),
    discount: formatBRL(purchase.discount),
    products: purchase.products.map((product) => `${product.quantity} × ${product.name} (${formatBRL(product.total)})`),
    notes: purchase.notes || "—",
  };
}

export default async function Purchases({ searchParams }: { searchParams: Promise<SearchParams> }) {
  const params = await searchParams;
  const filters = readPurchaseFilters(params);
  const page = readPage(params);
  const warning = ignoredFiltersMessage(filters);
  const filtered = Object.keys(filters).length > 0;

  let list: Paginated<Purchase> | null = null;
  let error: string | null = null;
  try {
    list = await apiFetch<Paginated<Purchase>>(`/purchases${toApiQuery(filters, page)}`);
  } catch (caught) {
    // Só erro da API vira aviso; o redirect do Next (sessão encerrada) e outros erros seguem adiante.
    if (!(caught instanceof ApiError)) throw caught;
    error = caught.message;
  }

  return (
    <Page
      title="Compras"
      description="Compras registradas, com filtros por código, cliente, data e valor."
      actions={
        <Link href="/purchases/new">
          <Button type="primary">Nova compra</Button>
        </Link>
      }
    >
      {warning && <Notice type="warning" message={warning} />}
      {error && <Notice type="error" message={error} />}
      {list && (
        <Panel>
          <PurchaseList
            rows={list.data.map(toRow)}
            emptyMessage={
              filtered ? "Nenhuma compra encontrada com esses filtros." : "Nenhuma compra registrada ainda."
            }
            filters={<PurchaseFilters key={JSON.stringify(filters)} initial={filters} />}
            pagination={{
              page: list.meta.current_page,
              total: list.meta.total,
              pageSize: list.meta.per_page,
              baseHref: `/purchases${toUrlQuery(filters)}`,
            }}
          />
        </Panel>
      )}
    </Page>
  );
}
