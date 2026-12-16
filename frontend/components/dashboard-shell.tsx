"use client";

import { useState, type ReactNode } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Button, Drawer, Grid, Layout, Menu, Typography } from "antd";
import type { MenuProps } from "antd";
import { DashboardOutlined, LogoutOutlined, MenuOutlined, ShoppingOutlined } from "@ant-design/icons";
import { Marca } from "./brand";

const { Sider, Header, Content } = Layout;

const ITENS = [
  { chave: "/", rotulo: "Dashboard", icone: <DashboardOutlined /> },
  { chave: "/purchases", rotulo: "Compras", icone: <ShoppingOutlined /> },
];

/** Item do menu correspondente à rota atual (ex.: /purchases destaca "Compras"). */
function chaveAtiva(caminho: string): string {
  const item = ITENS.find((i) => i.chave !== "/" && caminho.startsWith(i.chave));
  return item?.chave ?? "/";
}

/**
 * Casca do painel: menu lateral fixo em telas grandes (lg ou maior) e gaveta em tablet e celular.
 * Recebe a ação de sair do servidor, que é a única parte com acesso ao cookie da sessão.
 */
export function DashboardShell({
  email,
  sair,
  children,
}: {
  email: string;
  sair: () => Promise<void>;
  children: ReactNode;
}) {
  const caminho = usePathname();
  const telas = Grid.useBreakpoint();
  const [gavetaAberta, setGavetaAberta] = useState(false);
  const [recolhido, setRecolhido] = useState(false);

  const ativa = chaveAtiva(caminho);
  const rotuloAtual = ITENS.find((i) => i.chave === ativa)?.rotulo ?? "Gestão de Compras";
  const emTelaGrande = Boolean(telas.lg);

  const itensMenu: MenuProps["items"] = ITENS.map((i) => ({
    key: i.chave,
    icon: i.icone,
    label: (
      <Link href={i.chave} onClick={() => setGavetaAberta(false)}>
        {i.rotulo}
      </Link>
    ),
  }));

  const menu = <Menu theme="dark" mode="inline" selectedKeys={[ativa]} items={itensMenu} />;

  return (
    <Layout className="min-h-dvh">
      {emTelaGrande && (
        <Sider
          theme="dark"
          width={248}
          collapsible
          collapsed={recolhido}
          onCollapse={setRecolhido}
          collapsedWidth={80}
          className="painel-sider"
        >
          <div className="painel-sider-marca">
            <Marca tom="claro" compacta={recolhido} />
          </div>
          {menu}
        </Sider>
      )}

      {!emTelaGrande && (
        <Drawer
          placement="left"
          open={gavetaAberta}
          onClose={() => setGavetaAberta(false)}
          width={272}
          title={<Marca tom="claro" />}
          className="painel-gaveta"
        >
          {menu}
        </Drawer>
      )}

      <Layout>
        <Header className="painel-header">
          <div className="painel-header-esquerda">
            {!emTelaGrande && (
              <Button
                type="text"
                icon={<MenuOutlined />}
                aria-label="Abrir menu"
                onClick={() => setGavetaAberta(true)}
              />
            )}
            {emTelaGrande && (
              <Button
                type="text"
                icon={<MenuOutlined />}
                aria-label={recolhido ? "Expandir menu" : "Recolher menu"}
                onClick={() => setRecolhido((v) => !v)}
              />
            )}
            <Typography.Text strong className="painel-titulo-atual">
              {rotuloAtual}
            </Typography.Text>
          </div>

          <div className="painel-header-direita">
            <Typography.Text type="secondary" className="painel-email">
              {email}
            </Typography.Text>
            <form action={sair}>
              <Button htmlType="submit" icon={<LogoutOutlined />} aria-label="Sair">
                <span className="painel-sair-texto">Sair</span>
              </Button>
            </form>
          </div>
        </Header>

        <Content className="painel-conteudo">{children}</Content>
      </Layout>
    </Layout>
  );
}
