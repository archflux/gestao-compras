import { expect, test } from "@playwright/test";
import { aviso, enviarCompra, filtrarCompras, novaCompra, type FiltroCompras } from "./helpers";

test("a compra criada é encontrada pelos filtros código, nome, e-mail, CPF, data e valor", async ({ page }) => {
  const dados = novaCompra("LST");
  await page.goto("/purchases/new");
  await enviarCompra(page, dados);
  await expect(aviso(page, `Compra ${dados.codigo} registrada.`)).toBeVisible();

  const casos: Record<string, FiltroCompras[]> = {
    código: [{ rotulo: "Código", parametro: "reference_code", valor: dados.codigo }],
    nome: [{ rotulo: "Nome do cliente", parametro: "customer_name", valor: dados.cliente }],
    "e-mail": [{ rotulo: "E-mail do cliente", parametro: "customer_email", valor: dados.email }],
    CPF: [{ rotulo: "CPF do cliente", parametro: "customer_cpf", valor: dados.cpf }],
    data: [
      { rotulo: "Data inicial", parametro: "date_from", valor: dados.data },
      { rotulo: "Data final", parametro: "date_to", valor: dados.data },
    ],
    valor: [
      { rotulo: "Valor mínimo", parametro: "amount_min", valor: dados.valorUnitario },
      { rotulo: "Valor máximo", parametro: "amount_max", valor: dados.valorUnitario },
    ],
  };

  for (const [filtro, filtros] of Object.entries(casos)) {
    await filtrarCompras(page, filtros);

    await expect(page).toHaveURL(/\/purchases$/);
    await expect(page.getByText(dados.codigo, { exact: true }), `filtro por ${filtro}`).toBeVisible();
    await expect(page.getByText("1–1 de 1 compra encontrada", { exact: true }), `filtro por ${filtro}`).toBeVisible();
  }
});

test("filtro sem resultado mostra estado vazio", async ({ page }) => {
  await filtrarCompras(page, [{ rotulo: "Código", parametro: "reference_code", valor: "E2E-INEXISTENTE-000000" }]);

  await expect(page.getByText("Nenhuma compra encontrada com esses filtros.")).toBeVisible();
  await expect(page.getByText("0 compras encontradas", { exact: true })).toBeVisible();
});

test("Ver na listagem abre a compra filtrada pelo código, sem parâmetro na URL", async ({ page }) => {
  const dados = novaCompra("VER");
  await page.goto("/purchases/new");
  await enviarCompra(page, dados);
  await expect(aviso(page, `Compra ${dados.codigo} registrada.`)).toBeVisible();

  await page.getByRole("button", { name: "Ver na listagem" }).click();

  await expect(page).toHaveURL(/\/purchases$/);
  await expect(page.getByLabel("Código", { exact: true })).toHaveValue(dados.codigo);
  await expect(page.getByText(dados.codigo, { exact: true })).toBeVisible();
  await expect(page.getByText("1–1 de 1 compra encontrada", { exact: true })).toBeVisible();
});
