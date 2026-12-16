import { PeriodFilter } from "@/components/period-filter";
import { CustomerTotalsTable, ProductTotalsTable } from "@/components/totals-tables";
import { Metrics, Notice, Page, Panel } from "@/components/ui";
import { ApiError, apiFetch } from "@/lib/api/client";
import type { CustomerTotals, Paginated, ProductTotals, Summary } from "@/lib/api/types";
import { ignoredFiltersMessage, readPage, readPeriod, toApiQuery, toUrlQuery, type SearchParams } from "@/lib/filters";
import { formatBRL, formatCpf, formatInteger } from "@/lib/format";

type Totals = { summary: Summary; customers: Paginated<CustomerTotals>; products: Paginated<ProductTotals> };

export default async function Dashboard({ searchParams }: { searchParams: Promise<SearchParams> }) {
  const params = await searchParams;
  const period = readPeriod(params);
  const query = toApiQuery(period);
  const warning = ignoredFiltersMessage(period);
  const customersPage = readPage(params, "customers_page");
  const productsPage = readPage(params, "products_page");

  // Cada tabela pagina sozinha, preservando o período e a página da outra.
  const hrefKeeping = (param: string, value: number) => {
    const search = new URLSearchParams(toUrlQuery(period));
    search.set(param, String(value));
    return `/?${search.toString()}`;
  };

  let totals: Totals | null = null;
  let error: string | null = null;
  try {
    const [summary, customers, products] = await Promise.all([
      apiFetch<{ data: Summary }>(`/dashboard/summary${query}`),
      apiFetch<Paginated<CustomerTotals>>(`/dashboard/customers${toApiQuery(period, customersPage)}`),
      apiFetch<Paginated<ProductTotals>>(`/dashboard/products${toApiQuery(period, productsPage)}`),
    ]);
    totals = { summary: summary.data, customers, products };
  } catch (caught) {
    // Só erro da API vira aviso; o redirect do Next (sessão encerrada) e outros erros seguem adiante.
    if (!(caught instanceof ApiError)) throw caught;
    error = caught.message;
  }

  return (
    <Page
      title="Dashboard"
      description="Resumo das compras no período escolhido. Sem datas, considera todo o histórico."
    >
      {warning && <Notice type="warning" message={warning} />}
      {error && <Notice type="error" message={error} />}

      <Panel title="Período">
        <PeriodFilter key={JSON.stringify(period)} initial={period} />
      </Panel>

      {totals && (
        <>
          <Metrics
            items={[
              { title: "Compras", value: formatInteger(totals.summary.purchase_count) },
              { title: "Total de compras", value: formatBRL(totals.summary.total_amount) },
              { title: "Média por compra", value: formatBRL(totals.summary.average_amount) },
              { title: "Total de descontos", value: formatBRL(totals.summary.total_discount) },
              { title: "Média de descontos", value: formatBRL(totals.summary.average_discount) },
              { title: "Total de produtos", value: formatBRL(totals.summary.total_products_value) },
              { title: "Média de produtos", value: formatBRL(totals.summary.average_product_value) },
            ]}
          />

          <Panel title="Compras por cliente">
            <CustomerTotalsTable
              pagination={{
                page: totals.customers.meta.current_page,
                total: totals.customers.meta.total,
                pageSize: totals.customers.meta.per_page,
                baseHref: hrefKeeping("products_page", productsPage),
                param: "customers_page",
              }}
              rows={totals.customers.data.map((item) => ({
                key: item.customer.cpf,
                name: item.customer.name,
                email: item.customer.email,
                cpf: formatCpf(item.customer.cpf),
                purchases: formatInteger(item.purchase_count),
                total: formatBRL(item.total_amount),
                average: formatBRL(item.average_amount),
              }))}
            />
          </Panel>

          <Panel title="Compras por produto">
            <ProductTotalsTable
              pagination={{
                page: totals.products.meta.current_page,
                total: totals.products.meta.total,
                pageSize: totals.products.meta.per_page,
                baseHref: hrefKeeping("customers_page", customersPage),
                param: "products_page",
              }}
              rows={totals.products.data.map((item) => ({
                key: item.product.name,
                name: item.product.name,
                quantity: formatInteger(item.quantity),
                purchases: formatInteger(item.purchase_count),
                total: formatBRL(item.total_amount),
                average: formatBRL(item.average_amount),
              }))}
            />
          </Panel>
        </>
      )}
    </Page>
  );
}
