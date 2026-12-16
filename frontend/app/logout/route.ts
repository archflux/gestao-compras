import { clearSession, getToken } from "@/lib/session";

const API_URL = process.env.API_URL ?? "http://localhost:8088/api/v1";

/** Revoga o token no Laravel (falhas são ignoradas, o cookie é limpo mesmo assim) e volta à entrada. */
export async function GET() {
  const token = await getToken();
  if (token) {
    await fetch(`${API_URL}/auth/logout`, {
      method: "POST",
      headers: { Accept: "application/json", Authorization: `Bearer ${token}` },
      cache: "no-store",
    }).catch(() => undefined);
  }
  await clearSession();
  // Location relativo: atrás do Docker, request.url traz o host interno do contêiner.
  return new Response(null, { status: 307, headers: { Location: "/login" } });
}
