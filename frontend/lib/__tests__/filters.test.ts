import { describe, expect, it } from "vitest";
import {
  ignoredFiltersMessage,
  invalidFilterKeys,
  isIsoDate,
  parseDecimal,
  readPage,
  readPeriod,
  readPurchaseFilters,
  toApiQuery,
  toUrlQuery,
} from "../filters";

describe("readPurchaseFilters", () => {
  it("lê só os parâmetros conhecidos e preenchidos", () => {
    const filters = readPurchaseFilters({
      reference_code: "ABC-1",
      customer_name: "  ",
      unknown: "x",
      page: "2",
      amount_min: "10",
      customer_email: undefined,
    });
    expect(filters).toEqual({ reference_code: "ABC-1", amount_min: "10" });
  });

  it("usa o primeiro valor quando o parâmetro se repete", () => {
    expect(readPurchaseFilters({ customer_name: ["Maria", "João"] })).toEqual({ customer_name: "Maria" });
  });
});

describe("readPeriod", () => {
  it("devolve só as datas", () => {
    expect(readPeriod({ date_from: "2026-12-01", amount_min: "5" })).toEqual({
      date_from: "2026-12-01",
      date_to: undefined,
    });
  });
});

describe("readPage", () => {
  it("vale 1 quando ausente ou inválida", () => {
    expect(readPage({})).toBe(1);
    expect(readPage({ page: "0" })).toBe(1);
    expect(readPage({ page: "abc" })).toBe(1);
    expect(readPage({ page: "2.5" })).toBe(1);
    expect(readPage({ page: "-3" })).toBe(1);
  });

  it("lê a página informada", () => {
    expect(readPage({ page: "3" })).toBe(3);
    expect(readPage({ page: ["4", "9"] })).toBe(4);
  });
});

describe("parseDecimal", () => {
  it("aceita vírgula decimal e ponto", () => {
    expect(parseDecimal("150,5")).toBe("150.5");
    expect(parseDecimal("150,00")).toBe("150.00");
    expect(parseDecimal("150.00")).toBe("150.00");
    expect(parseDecimal("150")).toBe("150");
    expect(parseDecimal(" 20,10 ")).toBe("20.10");
  });

  it("recusa texto e formato de milhar com vírgula", () => {
    expect(parseDecimal("abc")).toBeNull();
    expect(parseDecimal("1.500,50")).toBeNull();
    expect(parseDecimal("150,")).toBeNull();
    expect(parseDecimal("-5")).toBeNull();
  });
});

describe("isIsoDate", () => {
  it("aceita datas que existem", () => {
    expect(isIsoDate("2026-12-01")).toBe(true);
    expect(isIsoDate("2024-02-29")).toBe(true);
  });

  it("recusa datas inexistentes e formatos diferentes", () => {
    expect(isIsoDate("2026-02-30")).toBe(false);
    expect(isIsoDate("2026-13-01")).toBe(false);
    expect(isIsoDate("01/12/2026")).toBe(false);
  });
});

describe("toApiQuery", () => {
  it("monta a query só com filtros válidos e normalizados", () => {
    const query = toApiQuery(
      {
        reference_code: "ABC-1",
        customer_cpf: "529.982.247-25",
        date_from: "2026-12-01",
        amount_min: "150,50",
        amount_max: "1.500,50",
      },
      2,
    );
    expect(query).toBe(
      "?reference_code=ABC-1&customer_cpf=529.982.247-25&date_from=2026-12-01&amount_min=150.50&page=2",
    );
  });

  it("devolve vazio sem filtros e sem página", () => {
    expect(toApiQuery({})).toBe("");
  });

  it("não envia datas inválidas", () => {
    expect(toApiQuery({ date_to: "2026-02-30" })).toBe("");
  });

  it("codifica o texto do usuário", () => {
    expect(toApiQuery({ customer_name: "Ana & Cia" })).toBe("?customer_name=Ana+%26+Cia");
  });
});

describe("toUrlQuery", () => {
  it("mantém o valor digitado, sem normalizar", () => {
    expect(toUrlQuery({ amount_min: "150,50" })).toBe("?amount_min=150%2C50");
  });

  it("inclui a página só quando informada", () => {
    expect(toUrlQuery({ reference_code: "A" }, 3)).toBe("?reference_code=A&page=3");
    expect(toUrlQuery({})).toBe("");
  });
});

describe("invalidFilterKeys e ignoredFiltersMessage", () => {
  it("aponta valores que serão ignorados", () => {
    const filters = { amount_min: "1.500,50", date_from: "2026-02-30", reference_code: "A" };
    expect(invalidFilterKeys(filters)).toEqual(["date_from", "amount_min"]);
    expect(ignoredFiltersMessage(filters)).toBe(
      "Filtros ignorados por valor inválido: data inicial, valor mínimo.",
    );
  });

  it("não avisa quando tudo é válido", () => {
    expect(ignoredFiltersMessage({ amount_max: "10,5" })).toBeNull();
  });
});
