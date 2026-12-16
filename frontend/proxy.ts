import { NextResponse, type NextRequest } from "next/server";
import { SESSION_COOKIE } from "@/lib/session-cookie";

/** Sem sessão, só a tela de entrada é pública. Com sessão, a tela de entrada volta ao painel. */
export function proxy(request: NextRequest) {
  const signedIn = request.cookies.has(SESSION_COOKIE);
  const path = request.nextUrl.pathname;

  if (!signedIn && path !== "/login") return NextResponse.redirect(new URL("/login", request.url));
  if (signedIn && path === "/login") return NextResponse.redirect(new URL("/", request.url));
  return NextResponse.next();
}

export const config = {
  matcher: ["/((?!_next/static|_next/image|brand/|icon.svg|favicon.ico).*)"],
};
