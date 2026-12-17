import { expect, test } from "@playwright/test";
import { aguardarBusca, aviso, enviarCompra, novaCompra } from "./helpers";

test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

test("carrossel de números rola até o último card e mostra a posição", async ({ page }) => {
  await page.goto("/");

  const carrossel = page.getByRole("region", { name: "Indicadores" });
  const primeiro = page.getByText("Total de compras", { exact: true });
  const ultimo = page.getByText("Média de produtos", { exact: true });

  await expect(carrossel).toBeVisible();
  await expect(primeiro).toBeInViewport();
  await expect(ultimo).not.toBeInViewport();
  await expect(page.getByText("Página 1 de 4", { exact: true })).toBeAttached();

  await carrossel.hover();
  await page.mouse.wheel(3000, 0);

  await expect(ultimo).toBeInViewport();
  await expect(page.getByText("Página 4 de 4", { exact: true })).toBeAttached();
  await expect(page).toHaveURL(/\/$/);
});

test("Mais filtros: o drawer aplica, fecha e volta à lista, sem query na URL", async ({ page }) => {
  // Compra própria, para o filtro por CPF trazer exatamente uma linha.
  const dados = novaCompra("MOB");
  await page.goto("/purchases/new");
  await enviarCompra(page, dados);
  await expect(aviso(page, `Compra ${dados.codigo} registrada.`)).toBeVisible();

  await page.goto("/purchases");
  const maisFiltros = page.getByRole("button", { name: "Mais filtros", exact: true });
  await expect(maisFiltros).toBeVisible();
  await maisFiltros.click();

  const gaveta = page.getByRole("dialog");
  await gaveta.getByLabel("CPF do cliente", { exact: true }).fill(dados.cpf);
  const busca = aguardarBusca(page, dados.cpf);
  await gaveta.getByRole("button", { name: "Filtrar", exact: true }).click();
  await busca;

  await expect(gaveta).toBeHidden();
  await expect(page).toHaveURL(/\/purchases$/);
  await expect(page.getByRole("button", { name: "Mais filtros (1)", exact: true })).toBeVisible();
  await expect(page.getByText(dados.codigo, { exact: true })).toBeVisible();
  await expect(page.getByText("1–1 de 1 compra encontrada", { exact: true })).toBeVisible();

  // Os valores ficam no formulário ao reabrir a gaveta.
  await page.getByRole("button", { name: "Mais filtros (1)", exact: true }).click();
  await expect(page.getByRole("dialog").getByLabel("CPF do cliente", { exact: true })).toHaveValue(dados.cpf);

  // Limpar na gaveta tira todos os filtros e volta à lista completa.
  await page.getByRole("dialog").getByRole("button", { name: "Limpar", exact: true }).click();
  await expect(page.getByRole("dialog")).toBeHidden();
  await expect(page.getByRole("button", { name: "Mais filtros", exact: true })).toBeVisible();
  await expect(page).toHaveURL(/\/purchases$/);
});
