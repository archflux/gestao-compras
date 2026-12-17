"use client";

import { useCallback, useEffect, useState } from "react";
import { Skeleton, Spin } from "antd";
import { buscarClientes, buscarProdutos, buscarResumo } from "@/app/dashboard-actions";
import { PeriodFilter } from "@/components/period-filter";
import { CustomerTotalsTable, ProductTotalsTable } from "@/components/totals-tables";
import { Metrics, Notice, Panel } from "@/components/ui";
import type { CustomerTotals, Paginated, ProductTotals, Summary } from "@/lib/api/types";
import { ignoredFiltersMessage, type PeriodFilters } from "@/lib/filters";
import { formatBRL, formatCpf, formatInteger } from "@/lib/format";
import { useConsulta } from "@/lib/use-consulta";

/** Dashboard: período e paginação das tabelas buscam de forma assíncrona; a URL fica em "/". */
export function PainelResumo() {
  const [periodo, setPeriodo] = useState<PeriodFilters>({});
  const resumo = useConsulta<Summary>();
  const clientes = useConsulta<Paginated<CustomerTotals>>();
  const produtos = useConsulta<Paginated<ProductTotals>>();
  const { consultar: consultarResumo } = resumo;
  const { consultar: consultarClientes } = clientes;
  const { consultar: consultarProdutos } = produtos;

  // Um período novo volta as duas tabelas para a página 1.
  const buscarTudo = useCallback(
    (novo: PeriodFilters) => {
      void consultarResumo(() => buscarResumo(novo));
      void consultarClientes(() => buscarClientes(novo, 1));
      void consultarProdutos(() => buscarProdutos(novo, 1));
    },
    [consultarResumo, consultarClientes, consultarProdutos],
  );

  const aplicar = useCallback(
    (novo: PeriodFilters) => {
      setPeriodo(novo);
      buscarTudo(novo);
    },
    [buscarTudo],
  );

  useEffect(() => {
    buscarTudo({});
  }, [buscarTudo]);

  const avisoPeriodo = ignoredFiltersMessage(periodo);
  const metricas = resumo.dados;

  return (
    <>
      {avisoPeriodo && <Notice type="warning" message={avisoPeriodo} />}

      <Panel title="Período">
        <PeriodFilter onAplicar={aplicar} />
      </Panel>

      {resumo.erro && <Notice type="error" message={resumo.erro} />}
      {metricas ? (
        <Spin spinning={resumo.carregando}>
          <Metrics
            items={[
              { title: "Compras", value: formatInteger(metricas.purchase_count) },
              { title: "Total de compras", value: formatBRL(metricas.total_amount) },
              { title: "Média por compra", value: formatBRL(metricas.average_amount) },
              { title: "Total de descontos", value: formatBRL(metricas.total_discount) },
              { title: "Média de descontos", value: formatBRL(metricas.average_discount) },
              { title: "Total de produtos", value: formatBRL(metricas.total_products_value) },
              { title: "Média de produtos", value: formatBRL(metricas.average_product_value) },
            ]}
          />
        </Spin>
      ) : (
        resumo.carregando && (
          <Panel>
            <Skeleton active paragraph={{ rows: 2 }} />
          </Panel>
        )
      )}

      <Panel title="Compras por cliente">
        {clientes.erro && <Notice type="error" message={clientes.erro} />}
        <CustomerTotalsTable
          carregando={clientes.carregando}
          rows={
            clientes.dados
              ? clientes.dados.data.map((item) => ({
                  key: item.customer.cpf,
                  name: item.customer.name,
                  email: item.customer.email,
                  cpf: formatCpf(item.customer.cpf),
                  purchases: formatInteger(item.purchase_count),
                  total: formatBRL(item.total_amount),
                  average: formatBRL(item.average_amount),
                }))
              : null
          }
          pagination={
            clientes.dados
              ? {
                  page: clientes.dados.meta.current_page,
                  total: clientes.dados.meta.total,
                  pageSize: clientes.dados.meta.per_page,
                  onChange: (page) => consultarClientes(() => buscarClientes(periodo, page)),
                }
              : undefined
          }
        />
      </Panel>

      <Panel title="Compras por produto">
        {produtos.erro && <Notice type="error" message={produtos.erro} />}
        <ProductTotalsTable
          carregando={produtos.carregando}
          rows={
            produtos.dados
              ? produtos.dados.data.map((item) => ({
                  key: item.product.name,
                  name: item.product.name,
                  quantity: formatInteger(item.quantity),
                  purchases: formatInteger(item.purchase_count),
                  total: formatBRL(item.total_amount),
                  average: formatBRL(item.average_amount),
                }))
              : null
          }
          pagination={
            produtos.dados
              ? {
                  page: produtos.dados.meta.current_page,
                  total: produtos.dados.meta.total,
                  pageSize: produtos.dados.meta.per_page,
                  onChange: (page) => consultarProdutos(() => buscarProdutos(periodo, page)),
                }
              : undefined
          }
        />
      </Panel>
    </>
  );
}
