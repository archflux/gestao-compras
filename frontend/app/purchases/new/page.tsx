import type { Metadata } from "next";
import { PurchaseForm } from "@/components/purchase-form";
import { Page } from "@/components/ui";
import { createPurchase } from "./actions";

export const metadata: Metadata = { title: "Nova compra" };

export default function NewPurchase() {
  return (
    <Page title="Nova compra" description="Lançamento manual. Um código de referência já registrado é ignorado.">
      <PurchaseForm save={createPurchase} />
    </Page>
  );
}
