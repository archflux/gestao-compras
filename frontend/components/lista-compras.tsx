"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { buscarCompras } from "@/app/purchases/actions";
import { PurchaseFilters } from "@/components/purchase-filters";
import { PurchaseList, type PurchaseRow } from "@/components/purchase-list";
import { Notice, Panel } from "@/components/ui";
import type { Paginated, Purchase } from "@/lib/api/types";
import {
  ignoredFiltersMessage,
  periodoInvertido,
  temFiltro,
  toApiQuery,
  type FilterKey,
  type PurchaseFilters as Filtros,
} from "@/lib/filters";
import { retirarFiltroInicial } from "@/lib/filtro-inicial";
import { formatBRL, formatCpf, formatDateTime } from "@/lib/format";
import { useConsulta } from "@/lib/use-consulta";

function toRow(purchase: Purchase): PurchaseRow {
  return {
    code: purchase.reference_code,
    customer: purchase.customer.name,
    email: purchase.customer.email,
    cpf: formatCpf(purchase.customer.cpf),
    date: formatDateTime(purchase.purchased_at),
    amount: formatBRL(purchase.amount),
    discount: formatBRL(purchase.discount),
    products: purchase.products.map((product) => `${product.quantity} × ${product.name} (${formatBRL(product.total)})`),
    notes: purchase.notes || "—",
  };
}

const BUSCA_ADIADA_MS = 400;

/** Listagem de compras: filtros e paginação buscam de forma assíncrona; a URL fica em /purchases. */
export function ListaCompras() {
  const [rascunho, setRascunho] = useState<Filtros>({});
  const [aplicados, setAplicados] = useState<Filtros>({});
  const { carregando, dados, erro, consultar } = useConsulta<Paginated<Purchase>>();
  const iniciada = useRef(false);

  // Aplicar um filtro volta para a página 1. Respostas de buscas anteriores são descartadas pelo useConsulta.
  const buscar = useCallback(
    (filtros: Filtros, pagina: number) => {
      setAplicados(filtros);
      void consultar(() => buscarCompras(filtros, pagina));
    },
    [consultar],
  );

  // Entrada vinda da Nova compra: o filtro inicial fica no sessionStorage e é lido uma vez.
  // O ref impede que o modo estrito do React (que roda o efeito duas vezes) aplique o filtro e depois o apague.
  useEffect(() => {
    if (iniciada.current) return;
    iniciada.current = true;
    const inicial = retirarFiltroInicial() ?? {};
    setRascunho(inicial);
    buscar(inicial, 1);
  }, [buscar]);

  // Busca automática: 400 ms após a última alteração, só se os filtros efetivos mudaram.
  // Filtrar e Limpar trocam `aplicados` e o cleanup cancela o timer pendente; desmontar também.
  // Período invertido não agenda busca: a lista segue com o último resultado até o período ser corrigido.
  useEffect(() => {
    if (toApiQuery(rascunho) === toApiQuery(aplicados)) return;
    if (periodoInvertido(rascunho)) return;
    const timer = setTimeout(() => buscar(rascunho, 1), BUSCA_ADIADA_MS);
    return () => clearTimeout(timer);
  }, [rascunho, aplicados, buscar]);

  function alterar(chave: FilterKey, valor: string) {
    setRascunho((atual) => ({ ...atual, [chave]: valor }));
  }

  function filtrar() {
    if (periodoInvertido(rascunho)) return;
    buscar(rascunho, 1);
  }

  function limpar() {
    setRascunho({});
    buscar({}, 1);
  }

  const paginacao = dados
    ? {
        page: dados.meta.current_page,
        total: dados.meta.total,
        pageSize: dados.meta.per_page,
        onChange: (page: number) => buscar(aplicados, page),
      }
    : undefined;

  const avisoFiltros = ignoredFiltersMessage(aplicados);

  return (
    <>
      {avisoFiltros && <Notice type="warning" message={avisoFiltros} />}
      {erro && <Notice type="error" message={erro} />}

      <Panel>
        <PurchaseList
          rows={dados ? dados.data.map(toRow) : null}
          carregando={carregando}
          emptyMessage={
            temFiltro(aplicados) ? "Nenhuma compra encontrada com esses filtros." : "Nenhuma compra registrada ainda."
          }
          filters={
            <PurchaseFilters
              valores={rascunho}
              aplicados={aplicados}
              onChange={alterar}
              onAplicar={filtrar}
              onLimpar={limpar}
            />
          }
          destaque={aplicados}
          pagination={paginacao}
        />
      </Panel>
    </>
  );
}
