// Formatação para exibição em pt-BR. Datas e horas sempre no fuso de Brasília, qualquer que seja o fuso do servidor.

const TIME_ZONE = "America/Sao_Paulo";

const currency = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL" });
const integer = new Intl.NumberFormat("pt-BR");
const dateTime = new Intl.DateTimeFormat("pt-BR", {
  day: "2-digit",
  month: "2-digit",
  year: "numeric",
  hour: "2-digit",
  minute: "2-digit",
  timeZone: TIME_ZONE,
});

/** Valor em reais, ex.: "R$ 1.234,50". */
export function formatBRL(value: number): string {
  return currency.format(value);
}

/** Número inteiro com separador de milhar, ex.: "1.234". */
export function formatInteger(value: number): string {
  return integer.format(value);
}

/** Data e hora de Brasília, ex.: "01/12/2026, 10:30". */
export function formatDateTime(iso: string): string {
  return dateTime.format(new Date(iso));
}

/** CPF com máscara, ex.: "529.982.247-25". Texto sem 11 dígitos volta como veio. */
export function formatCpf(cpf: string): string {
  const digits = cpf.replace(/\D/g, "");
  if (digits.length !== 11) return cpf;
  return digits.replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, "$1.$2.$3-$4");
}
