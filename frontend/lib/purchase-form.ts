// Regras do lançamento manual de compra: total calculado e corpo enviado à API.

export type PurchaseFormValues = {
  reference_code: string;
  purchased_at: string;
  discount?: number | null;
  notes?: string;
  customer: { name: string; email: string; cpf: string };
  products: { name?: string; quantity?: number | null; unit_price?: number | null }[];
};

const cents = (value?: number | null) => Math.round((value ?? 0) * 100);

/** Soma dos produtos menos o desconto, calculada em centavos para não acumular erro de ponto flutuante. */
export function purchaseAmount(products: PurchaseFormValues["products"] = [], discount?: number | null): number {
  const total = products.reduce((sum, item) => sum + (item?.quantity ?? 0) * cents(item?.unit_price), 0);
  return (total - cents(discount)) / 100;
}

/** Corpo do POST /purchases. A data digitada é sempre interpretada no horário de Brasília. */
export function toPurchasePayload(values: PurchaseFormValues) {
  return {
    reference_code: values.reference_code.trim(),
    purchased_at: `${values.purchased_at}:00-03:00`,
    amount: purchaseAmount(values.products, values.discount),
    discount: values.discount ?? 0,
    notes: values.notes?.trim() || null,
    customer: values.customer,
    products: values.products,
  };
}
