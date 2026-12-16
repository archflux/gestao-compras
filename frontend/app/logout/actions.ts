"use server";

import { redirect } from "next/navigation";
import { clearSession, getToken } from "@/lib/session";

const API_URL = process.env.API_URL ?? "http://localhost:8088/api/v1";

/** Botão Sair: mesma revogação da rota /logout, sem passar pelo apiFetch (que redirecionaria em 401). */
export async function sair(): Promise<void> {
  const token = await getToken();
  if (token) {
    await fetch(`${API_URL}/auth/logout`, {
      method: "POST",
      headers: { Accept: "application/json", Authorization: `Bearer ${token}` },
      cache: "no-store",
    }).catch(() => undefined);
  }
  await clearSession();
  redirect("/login");
}
