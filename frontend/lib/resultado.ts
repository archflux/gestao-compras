// Resultado de uma chamada feita por server action. Erro da API volta como valor: o Next troca a mensagem
// de exceções lançadas no servidor por uma genérica em produção.
export type Resultado<T> = { ok: true; dados: T } | { ok: false; erro: string };
