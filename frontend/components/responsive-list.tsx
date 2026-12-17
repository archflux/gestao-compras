"use client";

// Lista de registros que vira tabela ou cartões conforme o espaço disponível do conteúdo (não da janela):
// - abaixo de TABLE_MIN_WIDTH (e sempre no celular) mostra cartões, sem rolagem horizontal;
// - a partir dela mostra tabela; colunas `secondary` só aparecem a partir de ALL_COLUMNS_MIN_WIDTH.
// Paginação do servidor: a página é pedida pelo componente pai (onChange), sem trocar a URL.
// `rows` null = ainda sem dados (esqueleto se estiver carregando). Com `carregando`, o conteúdo fica esmaecido.
// A contagem (ex.: "1–10 de 24 compras encontradas") fica acima dos resultados; a paginação, embaixo.

import { Fragment, useLayoutEffect, useRef, useState, type ReactNode } from "react";
import { Empty, Pagination, Skeleton, Spin, Table, type TableColumnsType } from "antd";
import { dividirDestaque, dividirDestaqueCpf } from "@/lib/destaque";
import { formatInteger } from "@/lib/format";

export const TABLE_MIN_WIDTH = 960;
export const ALL_COLUMNS_MIN_WIDTH = 1200;

/** Texto com o trecho da busca marcado. `cpf` compara só os dígitos e marca no texto formatado. */
export function Destacar({ texto, termo, cpf = false }: { texto: string; termo?: string | null; cpf?: boolean }) {
  const trechos = cpf ? dividirDestaqueCpf(texto, termo) : dividirDestaque(texto, termo);
  return (
    <>
      {trechos.map((trecho, indice) => (
        <Fragment key={indice}>
          {trecho.destacado ? <mark className="destaque-busca">{trecho.texto}</mark> : trecho.texto}
        </Fragment>
      ))}
    </>
  );
}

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
  /** Recebe a página escolhida na paginação. */
  onChange: (page: number) => void;
};

export type Contagem = { singular: string; plural: string };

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
  contagem,
  carregando = false,
  filters,
  pagination,
}: {
  rows: T[] | null;
  rowKey: (row: T) => string;
  columns: ListColumn<T>[];
  emptyMessage: string;
  /** Rótulo da contagem no topo, no singular e no plural. */
  contagem: Contagem;
  carregando?: boolean;
  filters?: ReactNode;
  /** Sem paginação, a lista mostra todas as linhas recebidas. */
  pagination?: PageInfo;
}) {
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

  let corpo: ReactNode = null;
  if (rows === null) {
    corpo = carregando ? (
      <div className="cartao-tabela">
        <Skeleton active title={false} paragraph={{ rows: 4 }} />
      </div>
    ) : null;
  } else if (rows.length === 0) {
    corpo = (
      <div className="cartao-tabela">
        <Empty image={Empty.PRESENTED_IMAGE_SIMPLE} description={emptyMessage} />
      </div>
    );
  } else if (asTable) {
    corpo = (
      <div className="cartao-tabela">
        <Table<T> rowKey={rowKey} columns={tableColumns} dataSource={rows} pagination={false} />
      </div>
    );
  } else {
    corpo = (
      <div key={pagination?.page} className="lista-cartoes">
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
    );
  }

  let contagemTexto: string | null = null;
  if (rows !== null) {
    const total = pagination ? pagination.total : rows.length;
    const palavra = total === 1 ? contagem.singular : contagem.plural;
    if (pagination && rows.length > 0) {
      const primeiro = (pagination.page - 1) * pagination.pageSize + 1;
      contagemTexto = `${primeiro}–${primeiro + rows.length - 1} de ${formatInteger(total)} ${palavra}`;
    } else {
      contagemTexto = `${formatInteger(total)} ${palavra}`;
    }
  }

  return (
    <div ref={ref} className="lista-responsiva">
      {filters}

      {contagemTexto && <span className="lista-contagem">{contagemTexto}</span>}

      <Spin spinning={carregando}>{corpo}</Spin>

      {rows && rows.length > 0 && pagination && pagination.total > pagination.pageSize && (
        <div className="lista-paginacao">
          <Pagination
            current={pagination.page}
            pageSize={pagination.pageSize}
            total={pagination.total}
            showSizeChanger={false}
            onChange={(page) => pagination.onChange(page)}
          />
        </div>
      )}
    </div>
  );
}
