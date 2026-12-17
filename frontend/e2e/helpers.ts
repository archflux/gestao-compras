import { randomUUID } from "node:crypto";
import { expect, type Page } from "@playwright/test";

/** CPF válido da especificação, para os cenários que não precisam de cliente próprio. */
export const CPF_VALIDO = "529.982.247-25";

export type DadosCompra = {
  codigo: string;
  /** AAAA-MM-DD, enviada às 10:30 de Brasília. */
  data: string;
  cliente: string;
  email: string;
  cpf: string;
  produto: string;
  /** Valor unitário no formato digitado, ex.: "1234,56". Com quantidade 1, é também o valor da compra. */
  valorUnitario: string;
};

const sorteio = (min: number, max: number) => Math.floor(Math.random() * (max - min + 1)) + min;

function digitoCpf(digitos: number[], pesoInicial: number): number {
  const soma = digitos.reduce((total, digito, indice) => total + digito * (pesoInicial - indice), 0);
  const resto = (soma * 10) % 11;
  return resto === 10 ? 0 : resto;
}

/** CPF com dígitos verificadores corretos. Cada teste usa o seu, assim o cliente não é compartilhado. */
export function gerarCpf(): string {
  const base = Array.from({ length: 9 }, () => sorteio(0, 9));
  const digitos = [...base, digitoCpf(base, 10)];
  digitos.push(digitoCpf(digitos, 11));
  const texto = digitos.join("");
  return `${texto.slice(0, 3)}.${texto.slice(3, 6)}.${texto.slice(6, 9)}-${texto.slice(9)}`;
}

function dataAleatoria(): string {
  const dia = Date.UTC(1990, 0, 1) + sorteio(0, 12000) * 86_400_000;
  return new Date(dia).toISOString().slice(0, 10);
}

function valorAleatorio(): string {
  return `${sorteio(1000, 9999)},${String(sorteio(0, 99)).padStart(2, "0")}`;
}

/** Compra com código, cliente e valor únicos: cada filtro da listagem deve encontrar só esta compra. */
export function novaCompra(prefixo: string, sobrescrever: Partial<DadosCompra> = {}): DadosCompra {
  const sufixo = randomUUID().slice(0, 8);
  return {
    codigo: `E2E-${prefixo}-${Date.now()}-${sufixo}`,
    data: dataAleatoria(),
    cliente: `Cliente E2E ${sufixo}`,
    email: `e2e-${sufixo}@example.com`,
    cpf: gerarCpf(),
    produto: "Produto E2E",
    valorUnitario: valorAleatorio(),
    ...sobrescrever,
  };
}

/** Aviso da tela com o texto dado. O Next também põe um role="alert" vazio no corpo, por isso o filtro pelo texto. */
export function aviso(page: Page, texto: string) {
  return page.getByRole("alert").filter({ hasText: texto });
}

/**
 * Preenche o formulário de Nova compra (sem enviar).
 * Repete até os valores ficarem: se o React hidratar a página depois do preenchimento, ele zera os campos.
 */
export async function preencherCompra(page: Page, dados: DadosCompra): Promise<void> {
  const campos: [string, string][] = [
    ["Código de referência", dados.codigo],
    ["Data e hora (Brasília)", `${dados.data}T10:30`],
    ["Nome", dados.cliente],
    ["E-mail", dados.email],
    ["CPF", dados.cpf],
    ["Produto", dados.produto],
    ["Valor unitário", dados.valorUnitario],
  ];
  await expect(async () => {
    for (const [rotulo, valor] of campos) {
      await page.getByLabel(rotulo, { exact: true }).fill(valor);
    }
    for (const [rotulo, valor] of campos) {
      await expect(page.getByLabel(rotulo, { exact: true })).toHaveValue(valor, { timeout: 500 });
    }
  }).toPass();
}

/** Preenche e envia o formulário de Nova compra. */
export async function enviarCompra(page: Page, dados: DadosCompra): Promise<void> {
  await preencherCompra(page, dados);
  await page.getByRole("button", { name: "Registrar compra" }).click();
}

export type FiltroCompras = { rotulo: string; parametro: string; valor: string };

/** Espera a resposta da busca de compras (server action) cujo corpo contém o texto dado. */
export function aguardarBusca(page: Page, texto: string) {
  return page.waitForResponse(
    (resposta) =>
      resposta.request().headers()["next-action"] !== undefined &&
      (resposta.request().postData() ?? "").includes(texto),
  );
}

/**
 * Abre a listagem e aplica os filtros pelo formulário. A busca é assíncrona e a URL não muda:
 * espera a resposta da busca antes de seguir. Repete se a página ainda não tiver hidratado.
 */
export async function filtrarCompras(page: Page, filtros: FiltroCompras[]): Promise<void> {
  await page.goto("/purchases");
  await expect(async () => {
    for (const { rotulo, valor } of filtros) {
      await page.getByLabel(rotulo, { exact: true }).fill(valor);
    }
    const busca = aguardarBusca(page, filtros[0].valor);
    await page.getByRole("button", { name: "Filtrar" }).click();
    await busca;
  }).toPass();
}
