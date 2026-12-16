import Image from "next/image";

/** Símbolo + "Gestão de " + "Compras". Sem estado: serve em server components e em client components. */
export function Marca({ tom = "escuro", compacta = false }: { tom?: "escuro" | "claro"; compacta?: boolean }) {
  // SVG estático: sem otimização do Next (o otimizador não aceita SVG por padrão).
  const simbolo = (
    <Image src="/brand/logo-mark.svg" alt="" width={32} height={32} unoptimized className="marca-simbolo" priority />
  );

  // Compacta (menu recolhido): só o símbolo, com o nome da marca para leitores de tela.
  if (compacta) {
    return (
      <span className="marca marca-compacta" aria-label="Gestão de Compras">
        {simbolo}
      </span>
    );
  }

  const cor = tom === "claro" ? "text-white" : "marca-texto-escuro";
  return (
    <span className="marca">
      {simbolo}
      <span className={`marca-texto ${cor}`}>
        Gestão de <span className="marca-flux">Compras</span>
      </span>
    </span>
  );
}
