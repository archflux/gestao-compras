import { describe, expect, it } from "vitest";
import { purchaseAmount, toPurchasePayload } from "../purchase-form";

describe("purchaseAmount", () => {
  it("soma os produtos e subtrai o desconto sem erro de arredondamento", () => {
    expect(purchaseAmount([{ quantity: 3, unit_price: 0.1 }, { quantity: 1, unit_price: 0.2 }], 0.1)).toBe(0.4);
  });

  it("ignora linhas ainda não preenchidas", () => {
    expect(purchaseAmount([{}, { quantity: 2, unit_price: 10 }])).toBe(20);
  });
});

describe("toPurchasePayload", () => {
  it("envia a data no horário de Brasília e o valor calculado", () => {
    const payload = toPurchasePayload({
      reference_code: " PED-1 ",
      purchased_at: "2026-12-16T10:30",
      customer: { name: "Maria", email: "maria@example.com", cpf: "52998224725" },
      products: [{ name: "Mouse", quantity: 2, unit_price: 45 }],
    });

    expect(payload).toMatchObject({
      reference_code: "PED-1",
      purchased_at: "2026-12-16T10:30:00-03:00",
      amount: 90,
      discount: 0,
      notes: null,
    });
  });
});
