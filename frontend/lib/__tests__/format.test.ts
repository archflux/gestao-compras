import { describe, expect, it } from "vitest";
import { formatBRL, formatCpf, formatDateTime, formatInteger } from "../format";

describe("formatBRL", () => {
  it("formata em reais com separadores pt-BR", () => {
    expect(formatBRL(1234.5).replace(/\s/g, " ")).toBe("R$ 1.234,50");
  });

  it("formata zero", () => {
    expect(formatBRL(0).replace(/\s/g, " ")).toBe("R$ 0,00");
  });
});

describe("formatInteger", () => {
  it("separa milhar", () => {
    expect(formatInteger(1234)).toBe("1.234");
  });
});

describe("formatDateTime", () => {
  it("mostra a hora de Brasília (UTC-3, sem horário de verão)", () => {
    expect(formatDateTime("2026-12-01T13:30:00Z")).toBe("01/12/2026, 10:30");
  });

  it("muda o dia quando a hora UTC cai antes das 03h", () => {
    expect(formatDateTime("2026-12-01T02:30:00Z")).toBe("30/11/2026, 23:30");
  });

  it("aceita a data com offset", () => {
    expect(formatDateTime("2026-12-01T10:30:00-03:00")).toBe("01/12/2026, 10:30");
  });
});

describe("formatCpf", () => {
  it("aplica a máscara em 11 dígitos", () => {
    expect(formatCpf("52998224725")).toBe("529.982.247-25");
  });

  it("aceita CPF já mascarado", () => {
    expect(formatCpf("529.982.247-25")).toBe("529.982.247-25");
  });

  it("devolve como veio quando não tem 11 dígitos", () => {
    expect(formatCpf("123")).toBe("123");
  });
});
