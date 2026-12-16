import { expect, test } from "@playwright/test";
import { aviso, enviarCompra, novaCompra } from "./helpers";

test("mostra as métricas e as tabelas por cliente e por produto", async ({ page }) => {
  // Garante ao menos uma compra, para as tabelas trazerem linhas.
  const dados = novaCompra("DSH");
  await page.goto("/purchases/new");
  await enviarCompra(page, dados);
  await expect(aviso(page, `Compra ${dados.codigo} registrada.`)).toBeVisible();

  await page.goto("/");
  await expect(page.getByRole("heading", { name: "Dashboard", level: 2 })).toBeVisible();
  for (const titulo of [
    "Total de compras",
    "Total de descontos",
    "Média de descontos",
    "Total de produtos",
    "Média de produtos",
  ]) {
    await expect(page.getByText(titulo, { exact: true })).toBeVisible();
  }
  await expect(page.getByText(/^R\$\s/).first()).toBeVisible();

  await expect(page.getByText("Compras por cliente", { exact: true })).toBeVisible();
  await expect(page.getByText("Compras por produto", { exact: true })).toBeVisible();

  const tabelas = page.getByRole("table");
  await expect(tabelas).toHaveCount(2);
  await expect(tabelas.nth(0).getByRole("columnheader", { name: "Cliente" })).toBeVisible();
  await expect(tabelas.nth(0).getByRole("row").nth(1)).toBeVisible();
  await expect(tabelas.nth(1).getByRole("columnheader", { name: "Produto" })).toBeVisible();
  await expect(tabelas.nth(1).getByRole("row").nth(1)).toBeVisible();
});
