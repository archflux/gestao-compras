"use client";

import { useId, type ReactNode } from "react";
import { Alert, Button, Card, Input, Statistic, Typography } from "antd";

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
  return (
    <div className="grade-metricas">
      {items.map((item) => (
        <Card key={item.title} className="cartao cartao-metrica">
          <Statistic title={item.title} value={item.value} prefix={item.icon} />
        </Card>
      ))}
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
