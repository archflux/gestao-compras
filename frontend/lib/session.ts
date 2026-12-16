import "server-only";
import { cookies } from "next/headers";
import { SESSION_COOKIE, USER_COOKIE } from "./session-cookie";
import type { User } from "./api/types";

export { SESSION_COOKIE };

const MAX_AGE_SECONDS = 60 * 60 * 8;

function cookieOptions() {
  return {
    httpOnly: true,
    sameSite: "lax" as const,
    secure: process.env.SESSION_COOKIE_SECURE === "true",
    path: "/",
    maxAge: MAX_AGE_SECONDS,
  };
}

export async function getToken(): Promise<string | null> {
  return (await cookies()).get(SESSION_COOKIE)?.value ?? null;
}

export async function getUser(): Promise<User | null> {
  const store = await cookies();
  const raw = store.get(USER_COOKIE)?.value;
  if (!store.get(SESSION_COOKIE) || !raw) return null;
  try {
    return JSON.parse(raw) as User;
  } catch {
    return null;
  }
}

export async function setSession(token: string, user: User): Promise<void> {
  const store = await cookies();
  store.set(SESSION_COOKIE, token, cookieOptions());
  store.set(USER_COOKIE, JSON.stringify(user), cookieOptions());
}

export async function clearSession(): Promise<void> {
  const store = await cookies();
  store.delete(SESSION_COOKIE);
  store.delete(USER_COOKIE);
}
