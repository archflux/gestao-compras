import { useSyncExternalStore } from "react";

/** Celular: abaixo de 768px, o mesmo ponto do `md` do Tailwind. */
export const MOBILE_QUERY = "(max-width: 767px)";

/**
 * Valor atual de uma media query. No servidor e na hidratação vale false (layout de desktop);
 * depois da hidratação o navegador entrega o valor real.
 */
export function useMediaQuery(query: string): boolean {
  return useSyncExternalStore(
    (notificar) => {
      const media = window.matchMedia(query);
      media.addEventListener("change", notificar);
      return () => media.removeEventListener("change", notificar);
    },
    () => window.matchMedia(query).matches,
    () => false,
  );
}

export function useCelular(): boolean {
  return useMediaQuery(MOBILE_QUERY);
}
