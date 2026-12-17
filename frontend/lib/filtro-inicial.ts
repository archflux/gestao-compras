import { PURCHASE_FILTER_KEYS, type PurchaseFilters } from "./filters";

// Filtro que a listagem aplica ao abrir, sem URL. A Nova compra grava o código do lançamento aqui
// e a listagem lê uma única vez (ao ler, apaga).
const CHAVE = "compras:filtro-inicial";

export function guardarFiltroInicial(
  filtros: PurchaseFilters,
  armazenamento: Pick<Storage, "setItem"> = window.sessionStorage,
): void {
  armazenamento.setItem(CHAVE, JSON.stringify(filtros));
}

/** Lê e apaga o filtro gravado. Conteúdo inválido vira null. */
export function retirarFiltroInicial(
  armazenamento: Pick<Storage, "getItem" | "removeItem"> = window.sessionStorage,
): PurchaseFilters | null {
  const bruto = armazenamento.getItem(CHAVE);
  armazenamento.removeItem(CHAVE);
  if (!bruto) return null;

  let valor: unknown;
  try {
    valor = JSON.parse(bruto);
  } catch {
    return null;
  }
  if (!valor || typeof valor !== "object") return null;

  const filtros: PurchaseFilters = {};
  for (const chave of PURCHASE_FILTER_KEYS) {
    const texto = (valor as Record<string, unknown>)[chave];
    if (typeof texto === "string" && texto.trim()) filtros[chave] = texto;
  }
  return filtros;
}
