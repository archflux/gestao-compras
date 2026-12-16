"use client";

import { Button, Result } from "antd";
import { Panel } from "@/components/ui";

export default function Erro({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return (
    <Panel>
      <Result
        status="error"
        title="Algo deu errado"
        subTitle="Não foi possível carregar esta tela. Tente de novo."
        extra={
          <Button type="primary" onClick={reset}>
            Tentar de novo
          </Button>
        }
      />
    </Panel>
  );
}
