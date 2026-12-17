"use client";

import { useId, useRef, useState, type ReactNode } from "react";
import { Alert, Button, Card, Input, Statistic, Typography } from "antd";
import { useCelular } from "@/lib/use-media";

export function Page({
  title,
  description,
  actions,
  children,
}: {
  title: string;
  description?: string;
  actions?: ReactNode;
  children: ReactNode;
}) {
  return (
    <div className="pagina">
      <header className="pagina-cabecalho">
        <div className="min-w-0">
          <Typography.Title level={2} className="pagina-titulo">
            {title}
          </Typography.Title>
          {description && <Typography.Paragraph className="pagina-descricao">{description}</Typography.Paragraph>}
        </div>
        {actions && <div className="pagina-acoes">{actions}</div>}
      </header>
      {children}
    </div>
  );
}

export function Panel({ title, children }: { title?: ReactNode; children: ReactNode }) {
  return (
    <Card title={title} className="cartao">
      {children}
    </Card>
  );
}

export function Metrics({ items }: { items: { title: string; value: string; icon?: ReactNode }[] }) {
  const celular = useCelular();
  const trilha = useRef<HTMLDivElement>(null);
  const [atual, setAtual] = useState(0);

  const cartao = (item: (typeof items)[number]) => (
    <Card key={item.title} className="cartao cartao-metrica">
      <Statistic title={item.title} value={item.value} prefix={item.icon} />
    </Card>
  );

  if (!celular) return <div className="grade-metricas">{items.map(cartao)}</div>;

  // Celular: carrossel com arraste (scroll-snap), duas métricas por página, uma sobre a outra.
  const paginas = Array.from({ length: Math.ceil(items.length / 2) }, (_, indice) =>
    items.slice(indice * 2, indice * 2 + 2),
  );

  // A posição sai de quanto a trilha já rolou (0 = início, último = fim).
  function aoRolar() {
    const elemento = trilha.current;
    if (!elemento) return;
    const maximo = elemento.scrollWidth - elemento.clientWidth;
    setAtual(maximo > 0 ? Math.round((elemento.scrollLeft / maximo) * (paginas.length - 1)) : 0);
  }

  return (
    <div className="carrossel-metricas">
      <div ref={trilha} className="carrossel" role="region" aria-label="Indicadores" onScroll={aoRolar}>
        {paginas.map((grupo, indice) => (
          <div key={indice} className="carrossel-pagina">
            {grupo.map(cartao)}
          </div>
        ))}
      </div>
      {paginas.length > 1 && (
        <div className="carrossel-posicao">
          <div className="carrossel-indicadores" aria-hidden="true">
            {paginas.map((_, indice) => (
              <span key={indice} className={indice === atual ? "carrossel-ponto carrossel-ponto-ativo" : "carrossel-ponto"} />
            ))}
          </div>
          <span className="sr-only">
            Página {atual + 1} de {paginas.length}
          </span>
        </div>
      )}
    </div>
  );
}

export function Notice({ type, message }: { type: "error" | "warning" | "info" | "success"; message: string }) {
  return <Alert type={type} showIcon message={message} />;
}

export function TextField({
  label,
  name,
  type = "text",
  defaultValue,
  autoComplete,
  required = false,
  autoFocus = false,
  password = false,
}: {
  label: string;
  name: string;
  type?: string;
  defaultValue?: string;
  autoComplete?: string;
  required?: boolean;
  autoFocus?: boolean;
  password?: boolean;
}) {
  const id = useId();
  const props = { id, name, defaultValue, autoComplete, required, autoFocus };
  return (
    <div className="campo">
      <label htmlFor={id} className="campo-rotulo">
        {label}
      </label>
      {password ? <Input.Password {...props} /> : <Input {...props} type={type} />}
    </div>
  );
}

export function SubmitButton({
  children,
  icon,
  disabled = false,
  block = false,
}: {
  children: ReactNode;
  icon?: ReactNode;
  disabled?: boolean;
  block?: boolean;
}) {
  return (
    <Button type="primary" htmlType="submit" icon={icon} disabled={disabled} block={block}>
      {children}
    </Button>
  );
}
