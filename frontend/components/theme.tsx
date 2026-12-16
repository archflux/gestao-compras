"use client";

import type { ReactNode } from "react";
import { ConfigProvider, unstableSetRender } from "antd";
import ptBR from "antd/locale/pt_BR";
import { createRoot } from "react-dom/client";

// Ant Design 5 usa um renderizador imperativo legado em alguns componentes de feedback.
// Com React 19 é preciso um adaptador createRoot (createRoot).
unstableSetRender((node, container) => {
  const root = createRoot(container);
  root.render(node);
  return async () => {
    await new Promise<void>((resolve) => setTimeout(resolve, 0));
    root.unmount();
  };
});

/** Tokens visuais: toda cor nova entra aqui, nunca hex solto em componente. */
const brand = {
  vermelho: "#e63e2e",
  laranja: "#ff5722",
  escuro: "#212121",
  escuroSuave: "#2b2b2b",
  fundo: "#f5f5f5",
  texto: "#212121",
  textoSuave: "#5c5c5c",
  borda: "#e0e0e0",
  foco: "#1351b4",
};

export function Theme({ children }: { children: ReactNode }) {
  return (
    <ConfigProvider
      locale={ptBR}
      theme={{
        token: {
          colorPrimary: brand.vermelho,
          colorLink: brand.vermelho,
          colorLinkHover: brand.laranja,
          colorInfo: brand.foco,
          colorSuccess: "#15803d",
          colorWarning: "#b45309",
          colorError: "#dc2626",

          fontFamily: 'var(--font-sans), "Segoe UI", Roboto, Arial, sans-serif',
          fontSize: 14,
          borderRadius: 8,
          borderRadiusLG: 12,
          // Um único tamanho de controle: "small" e "middle" têm a mesma altura (40px, alvo de toque mínimo).
          controlHeight: 40,
          controlHeightSM: 40,
          controlHeightLG: 46,

          colorBgLayout: brand.fundo,
          colorBgContainer: "#ffffff",
          colorBorder: brand.borda,
          colorBorderSecondary: "#ececec",
          colorText: brand.texto,
          colorTextSecondary: brand.textoSuave,
          colorTextHeading: brand.texto,
        },
        components: {
          Layout: {
            siderBg: brand.escuro,
            headerBg: "#ffffff",
            bodyBg: brand.fundo,
            headerPadding: "0 24px",
          },
          Menu: {
            darkItemBg: brand.escuro,
            darkItemHoverBg: brand.escuroSuave,
            darkItemSelectedBg: brand.vermelho,
            darkItemSelectedColor: "#ffffff",
            darkItemColor: "rgb(255 255 255 / 0.78)",
            darkItemHoverColor: "#ffffff",
          },
          Button: {
            primaryShadow: "none",
            defaultShadow: "none",
            fontWeight: 600,
            fontSize: 14,
            contentFontSizeSM: 14,
            paddingInline: 16,
            paddingInlineSM: 16,
          },
          Input: {
            paddingInline: 12,
          },
          Card: {
            headerFontSize: 16,
            headerHeight: 56,
          },
          Table: {
            headerBg: "#fafafa",
            headerColor: brand.textoSuave,
          },
        },
      }}
    >
      {children}
    </ConfigProvider>
  );
}
