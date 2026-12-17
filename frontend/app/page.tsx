import { PainelResumo } from "@/components/painel-resumo";
import { Page } from "@/components/ui";

export default function Dashboard() {
  return (
    <Page
      title="Dashboard"
      description="Resumo das compras no período escolhido. Sem datas, considera todo o histórico."
    >
      <PainelResumo />
    </Page>
  );
}
