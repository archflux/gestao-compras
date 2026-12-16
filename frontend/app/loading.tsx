// Enquanto a tela carrega no servidor: esqueleto no mesmo formato do Dashboard e da lista de compras.
// Sem componentes antd, para servir como fallback de qualquer rota.

export default function Loading() {
  return (
    <div className="pagina" role="status" aria-busy="true">
      <span className="sr-only">Carregando…</span>
      <div className="h-8 w-56 animate-pulse rounded-lg bg-black/5" />
      <div className="grade-metricas">
        {Array.from({ length: 4 }, (_, index) => (
          <div key={index} className="cartao-item h-24 animate-pulse" />
        ))}
      </div>
      <div className="cartao-tabela">
        {Array.from({ length: 5 }, (_, index) => (
          <div key={index} className="my-3 h-5 animate-pulse rounded bg-black/5" />
        ))}
      </div>
    </div>
  );
}
