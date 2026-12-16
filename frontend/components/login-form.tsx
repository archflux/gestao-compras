"use client";

import { useActionState } from "react";
import { LoginOutlined } from "@ant-design/icons";
import { Notice, SubmitButton, TextField } from "./ui";

/** Resultado de uma tentativa de entrar. Sucesso não volta: a ação grava a sessão e redireciona. */
export type EstadoLogin = {
  erro?: "credenciais" | "muitas" | "servidor";
  /** Devolvido em caso de erro para o campo não ficar vazio após a falha. */
  email?: string;
};

const MENSAGENS: Record<NonNullable<EstadoLogin["erro"]>, string> = {
  credenciais: "E-mail ou senha inválidos. Confira os dados e tente de novo.",
  muitas: "Muitas tentativas. Aguarde um minuto e tente de novo.",
  servidor: "Não foi possível entrar agora. Tente de novo em instantes.",
};

export function FormLogin({ entrar }: { entrar: (estado: EstadoLogin, formData: FormData) => Promise<EstadoLogin> }) {
  const [estado, acao, pendente] = useActionState<EstadoLogin, FormData>(entrar, {});

  return (
    <form action={acao} className="flex flex-col gap-4">
      <TextField
        label="E-mail"
        name="email"
        type="email"
        autoComplete="username"
        defaultValue={estado.email}
        required
        autoFocus
      />
      <TextField label="Senha" name="password" password autoComplete="current-password" required />
      {estado.erro && <Notice type="error" message={MENSAGENS[estado.erro]} />}
      <SubmitButton icon={<LoginOutlined />} disabled={pendente} block>
        Entrar
      </SubmitButton>
    </form>
  );
}
