import { expect, test } from "@playwright/test";
import { aguardarBusca, aviso, enviarCompra, novaCompra } from "./helpers";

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

test("período busca os totais de forma assíncrona, sem recarregar nem mudar a URL", async ({ page }) => {
  await page.goto("/");
  await expect(page.getByRole("heading", { name: "Dashboard", level: 2 })).toBeVisible();
  // Marca na janela: se a página recarregasse, a marca sumiria.
  await page.evaluate(() => {
    (window as unknown as Record<string, unknown>).marcaSemRecarga = true;
  });

  // Período no futuro: nenhuma compra cai nele, então as duas tabelas ficam vazias.
  await expect(async () => {
    await page.getByLabel("Data inicial", { exact: true }).fill("2099-01-01");
    await page.getByLabel("Data final", { exact: true }).fill("2099-12-31");
    const busca = aguardarBusca(page, "2099-01-01");
    await page.getByRole("button", { name: "Aplicar" }).click();
    await busca;
  }).toPass();

  await expect(page.getByText("Nenhuma compra no período.")).toHaveCount(2);
  await expect(page).toHaveURL(/\/$/);
  expect(await page.evaluate(() => (window as unknown as Record<string, unknown>).marcaSemRecarga)).toBe(true);

  await page.getByRole("button", { name: "Limpar período" }).click();
  await expect(page.getByLabel("Data inicial", { exact: true })).toHaveValue("");
  await expect(page).toHaveURL(/\/$/);
});
