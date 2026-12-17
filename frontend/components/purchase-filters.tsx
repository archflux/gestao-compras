"use client";

import { useState, type FormEvent } from "react";
import { Button, Drawer, Input } from "antd";
import { useCelular } from "@/lib/use-media";
import {
  contarFiltrosAdicionais,
  FILTROS_PRINCIPAIS,
  MENSAGEM_PERIODO_INVERTIDO,
  periodoInvertido,
  type FilterKey,
  type PurchaseFilters as Filters,
} from "@/lib/filters";

// Valores digitados (`valores`) e filtros aplicados (`aplicados`) ficam no pai: fechar a gaveta não perde nada.
// No celular, só os principais aparecem na tela; os demais abrem numa gaveta à direita.
// Período invertido (data inicial depois da final): o aviso aparece junto à data final e Filtrar fica desabilitado.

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

const PRINCIPAIS = FIELDS.filter((field) => FILTROS_PRINCIPAIS.includes(field.key));
const ADICIONAIS = FIELDS.filter((field) => !FILTROS_PRINCIPAIS.includes(field.key));

export function PurchaseFilters({
  valores,
  aplicados,
  onChange,
  onAplicar,
  onLimpar,
}: {
  valores: Filters;
  aplicados: Filters;
  onChange: (key: FilterKey, value: string) => void;
  onAplicar: () => void;
  onLimpar: () => void;
}) {
  const celular = useCelular();
  const [gavetaAberta, setGavetaAberta] = useState(false);
  const adicionais = contarFiltrosAdicionais(aplicados);
  const invertido = periodoInvertido(valores);

  function renderCampo(field: (typeof FIELDS)[number]) {
    const id = `filtro-${field.key}`;
    const erroPeriodo = field.key === "date_to" && invertido;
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
          min={field.key === "date_to" ? valores.date_from || undefined : undefined}
          max={field.key === "date_from" ? valores.date_to || undefined : undefined}
          status={erroPeriodo ? "error" : undefined}
          aria-invalid={erroPeriodo || undefined}
          aria-describedby={erroPeriodo ? `${id}-erro` : undefined}
          value={valores[field.key] ?? ""}
          onChange={(event) => onChange(field.key, event.target.value)}
        />
        {erroPeriodo && (
          <div id={`${id}-erro`} className="campo-erro" role="alert">
            {MENSAGEM_PERIODO_INVERTIDO}
          </div>
        )}
      </div>
    );
  }

  function enviar(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (invertido) return;
    onAplicar();
  }

  function aplicarNaGaveta(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (invertido) return;
    setGavetaAberta(false);
    onAplicar();
  }

  function limparNaGaveta() {
    setGavetaAberta(false);
    onLimpar();
  }

  return (
    <>
      <form onSubmit={enviar} aria-label="Filtrar compras">
        <div className="grade-campos">{(celular ? PRINCIPAIS : FIELDS).map(renderCampo)}</div>
        <div className="acoes-grupo acoes-grupo-esquerda mt-4">
          <Button type="primary" htmlType="submit" className="botao-linha-inteira" disabled={invertido}>
            Filtrar
          </Button>
          {celular && (
            <Button onClick={() => setGavetaAberta(true)}>
              {adicionais > 0 ? `Mais filtros (${adicionais})` : "Mais filtros"}
            </Button>
          )}
          <Button onClick={onLimpar}>Limpar filtros</Button>
        </div>
      </form>

      {celular && (
        <Drawer
          title="Mais filtros"
          placement="right"
          width={320}
          open={gavetaAberta}
          onClose={() => setGavetaAberta(false)}
        >
          <form onSubmit={aplicarNaGaveta} aria-label="Mais filtros de compras">
            <div className="campos-coluna">{ADICIONAIS.map(renderCampo)}</div>
            <div className="acoes-grupo mt-4">
              <Button type="primary" htmlType="submit" className="botao-linha-inteira" disabled={invertido}>
                Filtrar
              </Button>
              <Button className="botao-linha-inteira" onClick={limparNaGaveta}>
                Limpar
              </Button>
            </div>
          </form>
        </Drawer>
      )}
    </>
  );
}
