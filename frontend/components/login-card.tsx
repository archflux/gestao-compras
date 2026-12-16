import type { ReactNode } from "react";
import { Marca } from "./brand";

/** Casca da tela de entrada: mesma marca e mesmo cartão da referência. Sem estado: serve em server components. */
export function LoginCard({
  titulo,
  descricao,
  children,
}: {
  titulo: string;
  descricao?: string;
  children: ReactNode;
}) {
  return (
    <main className="login-fundo">
      <section className="login-cartao" aria-labelledby="login-titulo">
        <div className="login-marca">
          <Marca tom="escuro" />
        </div>
        <h1 id="login-titulo" className="login-titulo">
          {titulo}
        </h1>
        {descricao && <p className="login-subtitulo">{descricao}</p>}
        {children}
      </section>
    </main>
  );
}
