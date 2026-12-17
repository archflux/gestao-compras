"use server";

import { apiFetch, consultarApi } from "@/lib/api/client";
import type { Paginated, Purchase } from "@/lib/api/types";
import { paginaValida, toApiQuery, type PurchaseFilters } from "@/lib/filters";
import type { Resultado } from "@/lib/resultado";

/** Listagem de compras. Filtros e página vêm da tela; o token continua só no servidor. */
export async function buscarCompras(
  filtros: PurchaseFilters,
  pagina: number,
): Promise<Resultado<Paginated<Purchase>>> {
  return consultarApi(() => apiFetch<Paginated<Purchase>>(`/purchases${toApiQuery(filtros, paginaValida(pagina))}`));
}
