import { describe, expect, it } from "vitest";
import { guardarFiltroInicial, retirarFiltroInicial } from "../filtro-inicial";

/** Armazenamento em memória com a mesma forma do sessionStorage. */
function memoria() {
  const dados = new Map<string, string>();
  return {
    dados,
    setItem: (chave: string, valor: string) => void dados.set(chave, valor),
    getItem: (chave: string) => dados.get(chave) ?? null,
    removeItem: (chave: string) => void dados.delete(chave),
  };
}

describe("filtro inicial da listagem", () => {
  it("entrega o filtro gravado uma única vez", () => {
    const armazenamento = memoria();
    guardarFiltroInicial({ reference_code: "PED-1" }, armazenamento);

    expect(retirarFiltroInicial(armazenamento)).toEqual({ reference_code: "PED-1" });
    expect(retirarFiltroInicial(armazenamento)).toBeNull();
  });

  it("sem nada gravado devolve null", () => {
    expect(retirarFiltroInicial(memoria())).toBeNull();
  });

  it("ignora conteúdo inválido e campos desconhecidos ou vazios", () => {
    const armazenamento = memoria();
    armazenamento.setItem("compras:filtro-inicial", "{não é json");
    expect(retirarFiltroInicial(armazenamento)).toBeNull();

    armazenamento.setItem(
      "compras:filtro-inicial",
      JSON.stringify({ reference_code: "A", customer_name: "  ", page: "2", amount_min: 10 }),
    );
    expect(retirarFiltroInicial(armazenamento)).toEqual({ reference_code: "A" });
  });
});
