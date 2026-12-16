import fs from "node:fs";
import path from "node:path";
import { expect, test as setup } from "@playwright/test";
import { EMAIL, SENHA, SESSAO } from "./ambiente";

setup("login certo abre o Dashboard e guarda a sessão", async ({ page }) => {
  await page.goto("/login");
  await page.getByLabel("E-mail").fill(EMAIL);
  await page.getByLabel("Senha").fill(SENHA);
  await page.getByRole("button", { name: "Entrar" }).click();

  await expect(page.getByRole("heading", { name: "Dashboard", level: 2 })).toBeVisible();
  fs.mkdirSync(path.dirname(SESSAO), { recursive: true });
  await page.context().storageState({ path: SESSAO });
});
