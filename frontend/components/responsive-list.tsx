"use client";

// Lista de registros que vira tabela ou cartões conforme o espaço disponível do conteúdo (não da janela):
// - abaixo de TABLE_MIN_WIDTH (e sempre no celular) mostra cartões, sem rolagem horizontal;
// - a partir dela mostra tabela; colunas `secondary` só aparecem a partir de ALL_COLUMNS_MIN_WIDTH.
// Paginação do servidor: trocar de página navega para a mesma URL com `page` alterado.

import { useLayoutEffect, useRef, useState, type ReactNode } from "react";
import { useRouter } from "next/navigation";
import { Empty, Pagination, Table, type TableColumnsType } from "antd";

export const TABLE_MIN_WIDTH = 960;
export const ALL_COLUMNS_MIN_WIDTH = 1200;

export type ListColumn<T> = {
  key: string;
  title: string;
  render: (row: T) => ReactNode;
  /** title: nome do cartão · field (padrão): linha de dados. */
  role?: "title" | "field";
  /** Some da tabela quando o espaço é médio. Nos cartões aparece sempre. */
  secondary?: boolean;
  align?: "left" | "right";
};

export type PageInfo = {
  page: number;
  total: number;
  pageSize: number;
  /** Endereço atual sem `page`, com os filtros (ex.: "/purchases?customer_name=Maria"). */
  baseHref: string;
  /** Nome do parâmetro de página, quando há mais de uma lista na tela. */
  param?: string;
};

function pageHref(baseHref: string, page: number, param = "page"): string {
  const [path, query = ""] = baseHref.split("?");
  const params = new URLSearchParams(query);
  params.set(param, String(page));
  return `${path}?${params.toString()}`;
}

function useContentWidth() {
  const ref = useRef<HTMLDivElement>(null);
  const [width, setWidth] = useState<number | null>(null);

  // Antes de medir, mostra cartões (padrão mobile-first); useLayoutEffect evita o pisca na troca.
  useLayoutEffect(() => {
    const element = ref.current;
    if (!element) return;
    const measure = () => setWidth(element.clientWidth);
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(element);
    return () => observer.disconnect();
  }, []);

  return { ref, width };
}

export function ResponsiveList<T>({
  rows,
  rowKey,
  columns,
  emptyMessage,
  itemName,
  filters,
  pagination,
}: {
  rows: T[];
  rowKey: (row: T) => string;
  columns: ListColumn<T>[];
  emptyMessage: string;
  /** Substantivo no plural para o rodapé, ex.: "compras". */
  itemName: string;
  filters?: ReactNode;
  /** Sem paginação, a lista mostra todas as linhas recebidas. */
  pagination?: PageInfo;
}) {
  const router = useRouter();
  const { ref, width } = useContentWidth();

  const asTable = width !== null && width >= TABLE_MIN_WIDTH;
  const allColumns = width !== null && width >= ALL_COLUMNS_MIN_WIDTH;

  const tableColumns: TableColumnsType<T> = columns
    .filter((column) => allColumns || !column.secondary)
    .map((column) => ({
      title: column.title,
      key: column.key,
      align: column.align,
      render: (_value: unknown, row: T) => column.render(row),
    }));

  const titleColumn = columns.find((column) => column.role === "title");
  const fields = columns.filter((column) => column.role !== "title");

  const first = pagination ? (pagination.page - 1) * pagination.pageSize + 1 : 1;
  const counter = pagination
    ? `${first}–${first + rows.length - 1} de ${pagination.total} ${itemName}`
    : `${rows.length} ${itemName}`;

  return (
    <div ref={ref} className="lista-responsiva">
      {filters}

      {rows.length === 0 ? (
        <div className="cartao-tabela">
          <Empty image={Empty.PRESENTED_IMAGE_SIMPLE} description={emptyMessage} />
        </div>
      ) : asTable ? (
        <div className="cartao-tabela">
          <Table<T> rowKey={rowKey} columns={tableColumns} dataSource={rows} pagination={false} />
        </div>
      ) : (
        <div className="lista-cartoes">
          {rows.map((row) => (
            <article key={rowKey(row)} className="cartao-item">
              {titleColumn && (
                <div className="cartao-item-topo">
                  <div className="cartao-item-titulo">{titleColumn.render(row)}</div>
                </div>
              )}
              <dl className="cartao-item-campos">
                {fields.map((column) => (
                  <div key={column.key} className="cartao-item-campo">
                    <dt>{column.title}</dt>
                    <dd>{column.render(row)}</dd>
                  </div>
                ))}
              </dl>
            </article>
          ))}
        </div>
      )}

      {rows.length > 0 && (
        <div className="lista-rodape">
          <span className="lista-contagem">{counter}</span>
          {pagination && pagination.total > pagination.pageSize && (
            <Pagination
              current={pagination.page}
              pageSize={pagination.pageSize}
              total={pagination.total}
              showSizeChanger={false}
              onChange={(page) => router.push(pageHref(pagination.baseHref, page, pagination.param), { scroll: false })}
            />
          )}
        </div>
      )}
    </div>
  );
}
