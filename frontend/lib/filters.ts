// Filtros das telas Compras e Dashboard. Os nomes são os mesmos parâmetros da API, para a URL e a API conviverem sem tradução.
// A URL guarda o que a pessoa digitou; a query da API passa por normalização (vírgula decimal, datas válidas).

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
export type SearchParams = Record<string, string | string[] | undefined>;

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

function firstValue(value: string | string[] | undefined): string | undefined {
  const text = (Array.isArray(value) ? value[0] : value)?.trim();
  return text ? text : undefined;
}

/** Só os parâmetros conhecidos e preenchidos. Parâmetro repetido vale o primeiro. */
export function readPurchaseFilters(params: SearchParams): PurchaseFilters {
  const filters: PurchaseFilters = {};
  for (const key of PURCHASE_FILTER_KEYS) {
    const value = firstValue(params[key]);
    if (value !== undefined) filters[key] = value;
  }
  return filters;
}

export function readPeriod(params: SearchParams): PeriodFilters {
  const filters = readPurchaseFilters(params);
  return { date_from: filters.date_from, date_to: filters.date_to };
}

/** Página a partir de 1. Qualquer valor que não seja inteiro positivo vale 1. */
export function readPage(params: SearchParams, key = "page"): number {
  const page = Number(firstValue(params[key]));
  return Number.isSafeInteger(page) && page >= 1 ? page : 1;
}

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

/** Aviso para a tela quando algum filtro digitado na URL é ignorado. */
export function ignoredFiltersMessage(filters: PurchaseFilters): string | null {
  const invalid = invalidFilterKeys(filters);
  if (invalid.length === 0) return null;
  return `Filtros ignorados por valor inválido: ${invalid.map((key) => LABELS[key]).join(", ")}.`;
}

/** Query da URL da tela, com o que foi digitado. Vazio vira "". Página só entra se informada. */
export function toUrlQuery(filters: PurchaseFilters, page?: number): string {
  const query = new URLSearchParams();
  for (const key of PURCHASE_FILTER_KEYS) {
    const value = filters[key]?.trim();
    if (value) query.set(key, value);
  }
  if (page !== undefined) query.set("page", String(page));
  const text = query.toString();
  return text ? `?${text}` : "";
}

/** Query enviada à API: só filtros válidos, valores normalizados. Sempre leva a página. */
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
