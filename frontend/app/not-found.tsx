"use client";

import { Button, Result } from "antd";
import { Panel } from "@/components/ui";

export default function NaoEncontrada() {
  return (
    <Panel>
      <Result
        status="404"
        title="Página não encontrada"
        subTitle="O endereço acessado não existe ou foi movido."
        extra={
          <Button type="primary" href="/">
            Ir para o início
          </Button>
        }
      />
    </Panel>
  );
}
