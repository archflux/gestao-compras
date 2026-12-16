import { expect, test } from "@playwright/test";
import { EMAIL } from "./ambiente";
import { aviso } from "./helpers";

test.describe("Entrada sem sessão", () => {
  test("rota protegida sem sessão redireciona ao login", async ({ page }) => {
    await page.goto("/purchases");

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole("heading", { name: "Entrar" })).toBeVisible();
  });

  test("senha errada mostra erro", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel("E-mail").fill(EMAIL);
    await page.getByLabel("Senha").fill("senha-errada-123");
    await page.getByRole("button", { name: "Entrar" }).click();

    await expect(aviso(page, "E-mail ou senha inválidos")).toBeVisible();
  });
});
