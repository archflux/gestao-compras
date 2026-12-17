"use server";

import { apiFetch, consultarApi } from "@/lib/api/client";
import type { CustomerTotals, Paginated, ProductTotals, Summary } from "@/lib/api/types";
import { paginaValida, toApiQuery, type PeriodFilters } from "@/lib/filters";
import type { Resultado } from "@/lib/resultado";

// Cada bloco do Dashboard é uma busca própria: trocar a página de uma tabela não refaz as outras.

export async function buscarResumo(periodo: PeriodFilters): Promise<Resultado<Summary>> {
  return consultarApi(async () => (await apiFetch<{ data: Summary }>(`/dashboard/summary${toApiQuery(periodo)}`)).data);
}

export async function buscarClientes(
  periodo: PeriodFilters,
  pagina: number,
): Promise<Resultado<Paginated<CustomerTotals>>> {
  return consultarApi(() =>
    apiFetch<Paginated<CustomerTotals>>(`/dashboard/customers${toApiQuery(periodo, paginaValida(pagina))}`),
  );
}

export async function buscarProdutos(
  periodo: PeriodFilters,
  pagina: number,
): Promise<Resultado<Paginated<ProductTotals>>> {
  return consultarApi(() =>
    apiFetch<Paginated<ProductTotals>>(`/dashboard/products${toApiQuery(periodo, paginaValida(pagina))}`),
  );
}
