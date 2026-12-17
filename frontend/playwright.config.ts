import { defineConfig } from "@playwright/test";
import { BASE_URL, SESSAO } from "./e2e/ambiente";

const SEM_SESSAO = { cookies: [], origins: [] };

export default defineConfig({
  testDir: "./e2e",
  workers: 1,
  fullyParallel: false,
  retries: process.env.CI ? 1 : 0,
  reporter: [["list"], ["html", { open: "never" }]],
  use: {
    baseURL: BASE_URL,
    channel: process.env.CI ? "chrome" : "msedge",
    locale: "pt-BR",
    timezoneId: "America/Sao_Paulo",
    viewport: { width: 1440, height: 900 },
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
  },
  // O login é limitado pela API (5 por minuto): só o setup entra com a conta certa; os demais reutilizam a sessão.
  // "sair" roda por último porque revoga o token compartilhado.
  projects: [
    { name: "setup", testMatch: /auth\.setup\.ts/ },
    { name: "sem-sessao", testMatch: /autenticacao\.spec\.ts/, use: { storageState: SEM_SESSAO } },
    {
      name: "painel",
      testMatch: /(dashboard|nova-compra|listagem-compras|mobile|periodo-invertido)\.spec\.ts/,
      dependencies: ["setup"],
      use: { storageState: SESSAO },
    },
    { name: "sair", testMatch: /sair\.spec\.ts/, dependencies: ["painel"], use: { storageState: SESSAO } },
  ],
});
