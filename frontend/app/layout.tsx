import { AntdRegistry } from "@ant-design/nextjs-registry";
import type { Metadata, Viewport } from "next";
import { Montserrat } from "next/font/google";
import type { ReactNode } from "react";
import { DashboardShell } from "@/components/dashboard-shell";
import { Theme } from "@/components/theme";
import { getUser } from "@/lib/session";
import { sair } from "./logout/actions";
import "./globals.css";

const montserrat = Montserrat({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  display: "swap",
  variable: "--font-sans",
});

export const metadata: Metadata = {
  title: { default: "Gestão de Compras", template: "%s | Gestão de Compras" },
  description: "Gestão de compras.",
  applicationName: "Gestão de Compras",
  robots: { index: false, follow: false },
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  themeColor: "#e63e2e",
};

export default async function RootLayout({ children }: { children: ReactNode }) {
  const usuario = await getUser();

  return (
    <html lang="pt-BR" className={montserrat.variable}>
      <body>
        <AntdRegistry layer>
          <Theme>
          {usuario ? (
            <DashboardShell email={usuario.email} sair={sair}>
              {children}
            </DashboardShell>
          ) : (
            children
          )}
        </Theme>
        </AntdRegistry>
      </body>
    </html>
  );
}
