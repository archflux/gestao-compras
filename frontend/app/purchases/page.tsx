import Link from "next/link";
import { Button } from "antd";
import { ListaCompras } from "@/components/lista-compras";
import { Page } from "@/components/ui";

export default function Purchases() {
  return (
    <Page
      title="Compras"
      description="Compras registradas, com filtros por código, cliente, data e valor."
      actions={
        <Link href="/purchases/new" className="botao-linha-inteira">
          <Button type="primary" block>
            Nova compra
          </Button>
        </Link>
      }
    >
      <ListaCompras />
    </Page>
  );
}
