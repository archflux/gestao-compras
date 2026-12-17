import { describe, expect, it } from "vitest";
import {
  contarFiltrosAdicionais,
  ignoredFiltersMessage,
  invalidFilterKeys,
  isIsoDate,
  MENSAGEM_PERIODO_INVERTIDO,
  paginaValida,
  parseDecimal,
  periodoInvertido,
  temFiltro,
  toApiQuery,
} from "../filters";

describe("paginaValida", () => {
  it("aceita inteiro positivo e vale 1 para o resto", () => {
    expect(paginaValida(3)).toBe(3);
    expect(paginaValida(0)).toBe(1);
    expect(paginaValida(-3)).toBe(1);
    expect(paginaValida(2.5)).toBe(1);
    expect(paginaValida(Number.NaN)).toBe(1);
  });
});

describe("temFiltro", () => {
  it("ignora campos vazios ou só com espaços", () => {
    expect(temFiltro({})).toBe(false);
    expect(temFiltro({ customer_name: "  ", reference_code: "" })).toBe(false);
    expect(temFiltro({ customer_name: "Ana" })).toBe(true);
  });
});

describe("contarFiltrosAdicionais", () => {
  it("conta só os filtros fora de código e nome do cliente", () => {
    expect(contarFiltrosAdicionais({ reference_code: "A", customer_name: "Ana" })).toBe(0);
    expect(contarFiltrosAdicionais({ reference_code: "A", customer_cpf: "529.982.247-25", amount_min: "10" })).toBe(2);
    expect(contarFiltrosAdicionais({ amount_max: " " })).toBe(0);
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

describe("periodoInvertido", () => {
  it("é verdadeiro quando a data inicial é posterior à final", () => {
    expect(periodoInvertido({ date_from: "2026-12-20", date_to: "2026-12-10" })).toBe(true);
    expect(periodoInvertido({ date_from: "2026-03-01", date_to: "2026-02-28" })).toBe(true);
  });

  it("aceita datas iguais e início anterior ao fim", () => {
    expect(periodoInvertido({ date_from: "2026-12-10", date_to: "2026-12-10" })).toBe(false);
    expect(periodoInvertido({ date_from: "2026-12-01", date_to: "2026-12-10" })).toBe(false);
  });

  it("só com data inicial ou só com data final não é invertido", () => {
    expect(periodoInvertido({ date_from: "2026-12-20" })).toBe(false);
    expect(periodoInvertido({ date_from: "2026-12-20", date_to: "" })).toBe(false);
    expect(periodoInvertido({ date_to: "2026-12-10" })).toBe(false);
    expect(periodoInvertido({ date_from: "", date_to: "2026-12-10" })).toBe(false);
    expect(periodoInvertido({})).toBe(false);
  });

  it("data incompleta ou inexistente não conta como invertida", () => {
    expect(periodoInvertido({ date_from: "2026-12-20", date_to: "2026-1-5" })).toBe(false);
    expect(periodoInvertido({ date_from: "2026-02-30", date_to: "2026-01-01" })).toBe(false);
    expect(periodoInvertido({ date_from: "2026-12-20", date_to: "10/12/2026" })).toBe(false);
  });

  it("compara corretamente na virada de ano", () => {
    expect(periodoInvertido({ date_from: "2026-12-31", date_to: "2027-01-01" })).toBe(false);
    expect(periodoInvertido({ date_from: "2027-01-01", date_to: "2026-12-31" })).toBe(true);
  });

  it("tem mensagem fixa para o aviso da tela", () => {
    expect(MENSAGEM_PERIODO_INVERTIDO).toBe("A data final deve ser igual ou posterior à data inicial.");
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
