import { expect, test } from "@playwright/test";
import { CPF_VALIDO, aviso, enviarCompra, novaCompra, preencherCompra } from "./helpers";

test.describe("Nova compra", () => {
  test.beforeEach(async ({ page }) => {
    await page.goto("/purchases/new");
  });

  test("registra a compra com código único", async ({ page }) => {
    const dados = novaCompra("NOVA", { cpf: CPF_VALIDO });
    await enviarCompra(page, dados);

    await expect(aviso(page, `Compra ${dados.codigo} registrada.`)).toBeVisible();
  });

  test("repetir o código avisa que já existia", async ({ page }) => {
    const dados = novaCompra("REPETIDA", { cpf: CPF_VALIDO });
    await enviarCompra(page, dados);
    await expect(aviso(page, `Compra ${dados.codigo} registrada.`)).toBeVisible();

    await preencherCompra(page, dados);
    await page.getByRole("button", { name: "Registrar compra" }).click();

    await expect(aviso(page, `O código ${dados.codigo} já existia. Nada foi alterado.`)).toBeVisible();
  });

  test("CPF inválido mostra erro", async ({ page }) => {
    await enviarCompra(page, novaCompra("CPF", { cpf: "123.456.789-00" }));

    await expect(aviso(page, "deve ser um CPF válido")).toBeVisible();
  });
});
