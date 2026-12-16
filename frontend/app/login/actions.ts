"use server";

import { redirect } from "next/navigation";
import type { EstadoLogin } from "@/components/login-form";
import { ApiError, apiFetch } from "@/lib/api/client";
import type { User } from "@/lib/api/types";
import { setSession } from "@/lib/session";

type RespostaLogin = { data: { token: string; user: User } };

/** Erro volta pelo estado do formulário, sem parâmetro na URL. Sucesso grava a sessão e leva ao painel. */
export async function entrar(_estado: EstadoLogin, formData: FormData): Promise<EstadoLogin> {
  const email = String(formData.get("email") ?? "").trim();
  const senha = String(formData.get("password") ?? "");

  let resposta: RespostaLogin;
  try {
    resposta = await apiFetch<RespostaLogin>("/auth/login", {
      method: "POST",
      body: JSON.stringify({ email, password: senha }),
      anonymous: true,
    });
  } catch (erro) {
    if (erro instanceof ApiError && erro.status === 422) return { erro: "credenciais", email };
    if (erro instanceof ApiError && erro.status === 429) return { erro: "muitas", email };
    return { erro: "servidor", email };
  }

  await setSession(resposta.data.token, resposta.data.user);
  redirect("/");
}
