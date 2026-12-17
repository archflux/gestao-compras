import { expect, test, type Page } from "@playwright/test";

const MENSAGEM = "A data final deve ser igual ou posterior à data inicial.";

/** Conta as chamadas de server action (buscas) feitas pela página a partir de agora. */
function contarBuscas(page: Page): () => number {
  let total = 0;
  page.on("request", (requisicao) => {
    if (requisicao.headers()["next-action"] !== undefined) total += 1;
  });
  return () => total;
}

test("Dashboard: período invertido mostra o aviso na data final, desabilita Aplicar e não busca", async ({ page }) => {
  await page.goto("/");
  await expect(page.getByRole("heading", { name: "Dashboard", level: 2 })).toBeVisible();
  // As três buscas da carga inicial saem ao hidratar: espera assentar antes de contar.
  await page.waitForLoadState("networkidle");
  const buscas = contarBuscas(page);

  const inicio = page.getByLabel("Data inicial", { exact: true });
  const fim = page.getByLabel("Data final", { exact: true });
  await expect(async () => {
    await inicio.fill("2026-12-20");
    await fim.fill("2026-12-10");
    await expect(fim).toHaveValue("2026-12-10", { timeout: 500 });
  }).toPass();

  await expect(page.getByText(MENSAGEM, { exact: true })).toBeVisible();
  await expect(fim).toHaveAttribute("aria-invalid", "true");
  await expect(fim).toHaveAttribute("aria-describedby", "periodo-fim-erro");
  await expect(fim).toHaveAttribute("min", "2026-12-20");
  await expect(inicio).toHaveAttribute("max", "2026-12-10");
  await expect(page.getByRole("button", { name: "Aplicar", exact: true })).toBeDisabled();

  // Enter no campo não envia o formulário enquanto o período está invertido.
  const antes = buscas();
  await fim.press("Enter");
  await page.waitForTimeout(500);
  expect(buscas()).toBe(antes);

  // Limpar período remove o aviso e libera Aplicar.
  await page.getByRole("button", { name: "Limpar período" }).click();
  await expect(page.getByText(MENSAGEM, { exact: true })).toBeHidden();
  await expect(page.getByRole("button", { name: "Aplicar", exact: true })).toBeEnabled();
  await expect(fim).not.toHaveAttribute("aria-invalid", "true");
});

test("Compras: período invertido mostra o aviso, desabilita Filtrar e não dispara busca", async ({ page }) => {
  await page.goto("/purchases");
  await expect(page.getByText(/compras? encontrada/)).toBeVisible();
  await page.waitForLoadState("networkidle");
  const buscas = contarBuscas(page);

  const inicio = page.getByLabel("Data inicial", { exact: true });
  const fim = page.getByLabel("Data final", { exact: true });
  await expect(async () => {
    // Só a data inicial primeiro: isso agendaria uma busca automática, que o período invertido precisa cancelar.
    await inicio.fill("2026-12-20");
    await fim.fill("2026-12-10");
    await expect(fim).toHaveValue("2026-12-10", { timeout: 500 });
  }).toPass();

  await expect(page.getByText(MENSAGEM, { exact: true })).toBeVisible();
  await expect(fim).toHaveAttribute("aria-describedby", "filtro-date_to-erro");
  await expect(page.getByRole("button", { name: "Filtrar", exact: true })).toBeDisabled();

  // Passa do tempo da busca automática (400 ms): nenhuma chamada nova deve ter saído.
  const antes = buscas();
  await page.waitForTimeout(800);
  expect(buscas()).toBe(antes);

  // Corrigir o período libera a busca e remove o aviso.
  await expect(async () => {
    await fim.fill("2026-12-31");
    await expect(fim).toHaveValue("2026-12-31", { timeout: 500 });
  }).toPass();
  await expect(page.getByText(MENSAGEM, { exact: true })).toBeHidden();
  await expect(page.getByRole("button", { name: "Filtrar", exact: true })).toBeEnabled();

  // Limpar filtros remove o aviso e volta a lista completa.
  await page.getByRole("button", { name: "Limpar filtros", exact: true }).click();
  await expect(inicio).toHaveValue("");
  await expect(fim).toHaveValue("");
  await expect(page.getByText(MENSAGEM, { exact: true })).toBeHidden();
});
