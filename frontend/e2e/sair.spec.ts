import { expect, test } from "@playwright/test";

test("sair volta ao login", async ({ page }) => {
  await page.goto("/");
  await page.getByRole("button", { name: "Sair" }).click();

  await expect(page).toHaveURL(/\/login$/);
  await expect(page.getByRole("heading", { name: "Entrar" })).toBeVisible();
});
