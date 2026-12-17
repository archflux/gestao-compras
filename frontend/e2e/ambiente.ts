import path from "node:path";

// Padrões do .env.example da raiz; cada um pode ser sobrescrito por variável de ambiente.
export const BASE_URL = process.env.E2E_BASE_URL ?? "http://localhost:3005";
export const EMAIL = process.env.E2E_EMAIL ?? "admin@gestaodecompras.com.br";
export const SENHA = process.env.E2E_PASSWORD ?? "admin123";
export const SESSAO = path.join(__dirname, ".auth", "sessao.json");
