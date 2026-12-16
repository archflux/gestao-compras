"use server";

import { ApiError, apiFetch } from "@/lib/api/client";
import { toPurchasePayload, type PurchaseFormValues } from "@/lib/purchase-form";

export type CreateResult = { status: "created" | "ignored" } | { error: string };

export async function createPurchase(values: PurchaseFormValues): Promise<CreateResult> {
  try {
    const response = await apiFetch<{ meta: { status: "created" | "ignored" } }>("/purchases", {
      method: "POST",
      body: JSON.stringify(toPurchasePayload(values)),
    });
    return { status: response.meta.status };
  } catch (caught) {
    // Só erro da API vira aviso; o redirect de sessão encerrada segue adiante.
    if (!(caught instanceof ApiError)) throw caught;
    if (caught.status === 403) return { error: "Sua sessão não permite lançar compras. Saia e entre novamente." };
    return { error: caught.message };
  }
}
