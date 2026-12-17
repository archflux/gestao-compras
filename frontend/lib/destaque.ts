// Divide um texto nos trechos que batem com o termo da busca, para o destaque na tabela e nos cartões.
// Casamento igual ao da API: sem diferenciar maiúsculas, termo tratado como texto (não como padrão).

export type Trecho = { texto: string; destacado: boolean };

const CARACTERES_ESPECIAIS = /[.*+?^${}()|[\]\\]/g;

function dividir(texto: string, intervalos: [number, number][]): Trecho[] {
  const trechos: Trecho[] = [];
  let cursor = 0;
  for (const [inicio, fim] of intervalos) {
    if (inicio > cursor) trechos.push({ texto: texto.slice(cursor, inicio), destacado: false });
    trechos.push({ texto: texto.slice(inicio, fim), destacado: true });
    cursor = fim;
  }
  if (cursor < texto.length) trechos.push({ texto: texto.slice(cursor), destacado: false });
  return trechos;
}

/** Trechos do texto que batem com o termo. Termo vazio ou só com espaços não destaca nada. */
export function dividirDestaque(texto: string, termo?: string | null): Trecho[] {
  const busca = termo?.trim();
  if (!busca) return [{ texto, destacado: false }];
  const padrao = new RegExp(busca.replace(CARACTERES_ESPECIAIS, "\\$&"), "gi");
  const intervalos = [...texto.matchAll(padrao)].map((casamento): [number, number] => [
    casamento.index,
    casamento.index + casamento[0].length,
  ]);
  return dividir(texto, intervalos);
}

/**
 * Como dividirDestaque, mas só os dígitos do termo contam (a API compara o CPF apenas pelos números).
 * O trecho sai no texto formatado: "529" casa com "529.982.247-25" e "9.982" também fica marcado.
 */
export function dividirDestaqueCpf(texto: string, termo?: string | null): Trecho[] {
  const digitos = termo?.replace(/\D/g, "") ?? "";
  if (!digitos) return [{ texto, destacado: false }];

  const posicoes: number[] = [];
  for (let indice = 0; indice < texto.length; indice++) {
    if (/\d/.test(texto[indice])) posicoes.push(indice);
  }
  const sequencia = posicoes.map((posicao) => texto[posicao]).join("");

  const intervalos: [number, number][] = [];
  let inicio = sequencia.indexOf(digitos);
  while (inicio !== -1) {
    const fim = inicio + digitos.length;
    intervalos.push([posicoes[inicio], posicoes[fim - 1] + 1]);
    inicio = sequencia.indexOf(digitos, fim);
  }
  return dividir(texto, intervalos);
}
