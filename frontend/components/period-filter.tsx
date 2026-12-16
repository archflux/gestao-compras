"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import { Button, Input } from "antd";
import { toUrlQuery, type PeriodFilters } from "@/lib/filters";

// Período do Dashboard: as duas datas vão para a URL (date_from e date_to, dia inteiro, inclusive).
// Mesmo padrão de PurchaseFilters: o pai usa `key` com as datas atuais para reabrir o formulário quando a URL muda.

export function PeriodFilter({ initial }: { initial: PeriodFilters }) {
  const router = useRouter();
  const [values, setValues] = useState<PeriodFilters>(initial);

  function apply(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    router.push(`/${toUrlQuery(values)}`);
  }

  function clear() {
    setValues({});
    router.push("/");
  }

  return (
    <form onSubmit={apply} aria-label="Filtrar por período">
      <div className="grade-campos">
        <div className="campo">
          <label htmlFor="periodo-inicio" className="campo-rotulo">
            Data inicial
          </label>
          <Input
            id="periodo-inicio"
            type="date"
            value={values.date_from ?? ""}
            onChange={(event) => setValues((current) => ({ ...current, date_from: event.target.value }))}
          />
        </div>
        <div className="campo">
          <label htmlFor="periodo-fim" className="campo-rotulo">
            Data final
          </label>
          <Input
            id="periodo-fim"
            type="date"
            value={values.date_to ?? ""}
            onChange={(event) => setValues((current) => ({ ...current, date_to: event.target.value }))}
          />
        </div>
      </div>
      <div className="acoes-grupo acoes-grupo-esquerda mt-4">
        <Button type="primary" htmlType="submit">
          Aplicar
        </Button>
        <Button onClick={clear}>Limpar período</Button>
      </div>
    </form>
  );
}
