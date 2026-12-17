import { useCallback, useRef, useState } from "react";
import type { Resultado } from "./resultado";

export const ERRO_CONEXAO = "Não foi possível falar com o servidor.";

type Estado<T> = { carregando: boolean; dados: T | null; erro: string | null };

/**
 * Estado de uma consulta feita por server action. Cada chamada vence as anteriores:
 * a resposta de uma busca antiga que chega depois é descartada, para não sobrescrever a nova.
 */
export function useConsulta<T>() {
  const ultima = useRef(0);
  const [estado, setEstado] = useState<Estado<T>>({ carregando: true, dados: null, erro: null });

  const consultar = useCallback(async (busca: () => Promise<Resultado<T>>) => {
    const numero = ++ultima.current;
    // Mantém os dados anteriores enquanto carrega: a tela fica esmaecida, não vazia.
    setEstado((atual) => ({ ...atual, carregando: true, erro: null }));

    let resultado: Resultado<T> | undefined;
    try {
      resultado = await busca();
    } catch {
      resultado = { ok: false, erro: ERRO_CONEXAO };
    }

    // Sem resultado: o servidor redirecionou (sessão encerrada) e a tela vai sair daqui.
    if (!resultado || numero !== ultima.current) return;
    setEstado(
      resultado.ok
        ? { carregando: false, dados: resultado.dados, erro: null }
        : { carregando: false, dados: null, erro: resultado.erro },
    );
  }, []);

  return { ...estado, consultar };
}
