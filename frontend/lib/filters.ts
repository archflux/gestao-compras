// Filtros das telas Compras e Dashboard. Os nomes são os mesmos parâmetros da API.
// O que a pessoa digita fica no componente; a busca vai para server action, que monta a query da API
// com normalização (vírgula decimal, datas válidas).

export const PURCHASE_FILTER_KEYS = [
  "reference_code",
  "customer_name",
  "customer_email",
  "customer_cpf",
  "date_from",
  "date_to",
  "amount_min",
  "amount_max",
] as const;

export type FilterKey = (typeof PURCHASE_FILTER_KEYS)[number];
export type PurchaseFilters = Partial<Record<FilterKey, string>>;
export type PeriodFilters = Pick<PurchaseFilters, "date_from" | "date_to">;

/** Campos visíveis no celular; os demais ficam no painel "Mais filtros". */
export const FILTROS_PRINCIPAIS: readonly FilterKey[] = ["reference_code", "customer_name"];

const AMOUNT_KEYS: readonly FilterKey[] = ["amount_min", "amount_max"];
const DATE_KEYS: readonly FilterKey[] = ["date_from", "date_to"];

const LABELS: Record<FilterKey, string> = {
  reference_code: "código",
  customer_name: "nome do cliente",
  customer_email: "e-mail do cliente",
  customer_cpf: "CPF do cliente",
  date_from: "data inicial",
  date_to: "data final",
  amount_min: "valor mínimo",
  amount_max: "valor máximo",
};

const DECIMAL = /^\d+(\.\d+)?$/;
const ISO_DATE = /^(\d{4})-(\d{2})-(\d{2})$/;

/** Aceita vírgula ou ponto como separador decimal. Devolve o número no formato da API, ou null se inválido. */
export function parseDecimal(text: string): string | null {
  const normalized = text.trim().replace(",", ".");
  return DECIMAL.test(normalized) ? normalized : null;
}

/** Data YYYY-MM-DD que existe no calendário (rejeita 2026-02-30). */
export function isIsoDate(text: string): boolean {
  const match = ISO_DATE.exec(text);
  if (!match) return false;
  const year = Number(match[1]);
  const month = Number(match[2]);
  const day = Number(match[3]);
  const date = new Date(Date.UTC(year, month - 1, day));
  return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
}

/** Página a partir de 1. Qualquer valor que não seja inteiro positivo vale 1. */
export function paginaValida(pagina: number): number {
  return Number.isSafeInteger(pagina) && pagina >= 1 ? pagina : 1;
}

export const MENSAGEM_PERIODO_INVERTIDO = "A data final deve ser igual ou posterior à data inicial.";

/**
 * Data inicial posterior à final. Só vale com as duas datas válidas: vazia, incompleta ou inexistente
 * não conta aqui (segue o tratamento de invalidFilterKeys). Datas YYYY-MM-DD comparam como texto.
 */
export function periodoInvertido(periodo: PeriodFilters): boolean {
  const inicio = periodo.date_from?.trim() ?? "";
  const fim = periodo.date_to?.trim() ?? "";
  if (!isIsoDate(inicio) || !isIsoDate(fim)) return false;
  return inicio > fim;
}

/** Há algum filtro com texto preenchido? */
export function temFiltro(filters: PurchaseFilters): boolean {
  return PURCHASE_FILTER_KEYS.some((key) => filters[key]?.trim());
}

/** Quantos filtros fora dos principais têm texto (rótulo do botão "Mais filtros"). */
export function contarFiltrosAdicionais(filters: PurchaseFilters): number {
  return PURCHASE_FILTER_KEYS.filter((key) => !FILTROS_PRINCIPAIS.includes(key) && filters[key]?.trim()).length;
}

function normalizeForApi(key: FilterKey, value: string): string | null {
  if (AMOUNT_KEYS.includes(key)) return parseDecimal(value);
  if (DATE_KEYS.includes(key)) return isIsoDate(value) ? value : null;
  return value;
}

/** Chaves com valor preenchido que a API não aceitaria (valor ou data com formato inválido). */
export function invalidFilterKeys(filters: PurchaseFilters): FilterKey[] {
  return PURCHASE_FILTER_KEYS.filter((key) => {
    const value = filters[key]?.trim();
    return value !== undefined && value !== "" && normalizeForApi(key, value) === null;
  });
}

/** Aviso para a tela quando algum filtro aplicado é ignorado por valor inválido. */
export function ignoredFiltersMessage(filters: PurchaseFilters): string | null {
  const invalid = invalidFilterKeys(filters);
  if (invalid.length === 0) return null;
  return `Filtros ignorados por valor inválido: ${invalid.map((key) => LABELS[key]).join(", ")}.`;
}

/** Query enviada à API: só filtros válidos, valores normalizados. Página só entra se informada. */
export function toApiQuery(filters: PurchaseFilters, page?: number): string {
  const query = new URLSearchParams();
  for (const key of PURCHASE_FILTER_KEYS) {
    const value = filters[key]?.trim();
    if (!value) continue;
    const normalized = normalizeForApi(key, value);
    if (normalized !== null) query.set(key, normalized);
  }
  if (page !== undefined) query.set("page", String(page));
  const text = query.toString();
  return text ? `?${text}` : "";
}
