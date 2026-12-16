import "server-only";
import { redirect } from "next/navigation";
import { getToken } from "../session";

const API_URL = process.env.API_URL ?? "http://localhost:8088/api/v1";

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
  ) {
    super(message);
  }
}

type Options = RequestInit & { anonymous?: boolean };

/** Chamada à API Laravel a partir do servidor. Em 401 autenticado, encerra a sessão. */
export async function apiFetch<T>(path: string, { anonymous = false, headers, ...init }: Options = {}): Promise<T> {
  const token = anonymous ? null : await getToken();
  const response = await fetch(`${API_URL}${path}`, {
    ...init,
    cache: "no-store",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...headers,
    },
  });

  if (response.status === 401 && !anonymous) redirect("/logout");

  if (!response.ok) {
    const body = (await response.json().catch(() => null)) as { message?: string } | null;
    throw new ApiError(response.status, body?.message ?? "Não foi possível falar com o servidor.");
  }

  return (response.status === 204 ? undefined : await response.json()) as T;
}
