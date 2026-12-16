"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import { Button, Input } from "antd";
import { toUrlQuery, type FilterKey, type PurchaseFilters as Filters } from "@/lib/filters";

// Os valores ficam na URL: aplicar leva a /purchases com os parâmetros e a página 1.
// O pai usa `key` com os filtros atuais, então um filtro trocado pela URL (voltar, limpar) reabre o formulário com ele.

const FIELDS: {
  key: FilterKey;
  label: string;
  type: "text" | "date";
  placeholder?: string;
  inputMode?: "decimal";
}[] = [
  { key: "reference_code", label: "Código", type: "text" },
  { key: "customer_name", label: "Nome do cliente", type: "text" },
  { key: "customer_email", label: "E-mail do cliente", type: "text" },
  { key: "customer_cpf", label: "CPF do cliente", type: "text" },
  { key: "date_from", label: "Data inicial", type: "date" },
  { key: "date_to", label: "Data final", type: "date" },
  { key: "amount_min", label: "Valor mínimo", type: "text", placeholder: "0,00", inputMode: "decimal" },
  { key: "amount_max", label: "Valor máximo", type: "text", placeholder: "0,00", inputMode: "decimal" },
];

export function PurchaseFilters({ initial }: { initial: Filters }) {
  const router = useRouter();
  const [values, setValues] = useState<Filters>(initial);

  function update(key: FilterKey, value: string) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function apply(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    router.push(`/purchases${toUrlQuery(values)}`);
  }

  function clear() {
    setValues({});
    router.push("/purchases");
  }

  return (
    <form onSubmit={apply} aria-label="Filtrar compras">
      <div className="grade-campos">
        {FIELDS.map((field) => {
          const id = `filtro-${field.key}`;
          return (
            <div className="campo" key={field.key}>
              <label htmlFor={id} className="campo-rotulo">
                {field.label}
              </label>
              <Input
                id={id}
                type={field.type}
                inputMode={field.inputMode}
                placeholder={field.placeholder}
                value={values[field.key] ?? ""}
                onChange={(event) => update(field.key, event.target.value)}
              />
            </div>
          );
        })}
      </div>
      <div className="acoes-grupo acoes-grupo-esquerda mt-4">
        <Button type="primary" htmlType="submit">
          Filtrar
        </Button>
        <Button onClick={clear}>Limpar filtros</Button>
      </div>
    </form>
  );
}
