"use client";

import { useState, type FormEvent } from "react";
import { Button, Input } from "antd";
import { MENSAGEM_PERIODO_INVERTIDO, periodoInvertido, type PeriodFilters } from "@/lib/filters";

// Período do Dashboard: as datas ficam no formulário e só viram busca ao aplicar (dia inteiro, inclusive).
// Data inicial depois da final: não busca, o aviso aparece junto à data final e Aplicar fica desabilitado.

export function PeriodFilter({ onAplicar }: { onAplicar: (periodo: PeriodFilters) => void }) {
  const [valores, setValores] = useState<PeriodFilters>({});
  const invertido = periodoInvertido(valores);

  function aplicar(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (invertido) return;
    onAplicar(valores);
  }

  function limpar() {
    setValores({});
    onAplicar({});
  }

  return (
    <form onSubmit={aplicar} aria-label="Filtrar por período">
      <div className="grade-campos">
        <div className="campo">
          <label htmlFor="periodo-inicio" className="campo-rotulo">
            Data inicial
          </label>
          <Input
            id="periodo-inicio"
            type="date"
            max={valores.date_to || undefined}
            value={valores.date_from ?? ""}
            onChange={(event) => setValores((current) => ({ ...current, date_from: event.target.value }))}
          />
        </div>
        <div className="campo">
          <label htmlFor="periodo-fim" className="campo-rotulo">
            Data final
          </label>
          <Input
            id="periodo-fim"
            type="date"
            min={valores.date_from || undefined}
            status={invertido ? "error" : undefined}
            aria-invalid={invertido || undefined}
            aria-describedby={invertido ? "periodo-fim-erro" : undefined}
            value={valores.date_to ?? ""}
            onChange={(event) => setValores((current) => ({ ...current, date_to: event.target.value }))}
          />
          {invertido && (
            <div id="periodo-fim-erro" className="campo-erro" role="alert">
              {MENSAGEM_PERIODO_INVERTIDO}
            </div>
          )}
        </div>
      </div>
      <div className="acoes-grupo acoes-grupo-esquerda mt-4">
        <Button type="primary" htmlType="submit" className="botao-linha-inteira" disabled={invertido}>
          Aplicar
        </Button>
        <Button onClick={limpar}>Limpar período</Button>
      </div>
    </form>
  );
}
