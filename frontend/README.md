# Painel de Compras (front-end)

Next.js 16, React 19, Ant Design e Tailwind. Para subir tudo com Docker, veja o [README da raiz](../README.md).

## Sobre

É a interface web de quem acompanha as compras. Exige login e tem três telas:

- **Dashboard:** indicadores gerais (quantidade, totais e médias de compras, descontos e produtos) e os totais por cliente e por produto, com filtro de período.
- **Compras:** listagem com busca por código, cliente, data e valor, que pesquisa enquanto se digita e destaca o termo encontrado.
- **Nova compra:** formulário para registrar uma compra manualmente.

Funciona no computador e no celular: nas telas pequenas, os indicadores viram um carrossel e os filtros extras ficam em um painel lateral.

Interage apenas com a API (`backend/`): é ela quem guarda e calcula tudo, e o painel não acessa banco nem a loja. As compras feitas na loja WooCommerce (`woocommerce/`) aparecem aqui porque a API as recebe e registra.

## Desenvolvimento local

Com a API no ar (`docker compose up -d` na raiz), pare o contêiner do painel para liberar a porta e rode:

```bash
docker compose stop web
cd frontend
cp .env.example .env.local
npm ci
npm run dev
```

O painel abre em http://localhost:3005.

## Como funciona

O navegador não fala com a API. Componentes de servidor e *server actions* chamam o Laravel com o token guardado em cookie `httpOnly`. O arquivo `proxy.ts` protege as rotas, e uma resposta 401 encerra a sessão.

| Pasta | Conteúdo |
|---|---|
| `app/` | Telas: login, Dashboard (`/`) e Compras (`/purchases`) e Nova compra (`/purchases/new`) |
| `components/` | Casca do painel, tema, listas e filtros |
| `lib/` | Cliente da API, sessão, formatação e filtros |

Filtros, paginação e período buscam de forma assíncrona (server actions). A URL fica em `/` e `/purchases`, sem parâmetros: um filtro não pode ser salvo nem compartilhado por link. A única exceção é a Nova compra, que abre a listagem já filtrada pelo código do lançamento, levado pelo `sessionStorage`.

## Verificações

```bash
npm run lint
npm run typecheck
npm test
npm run build
```

## Testes E2E

Com o painel no ar em http://localhost:3005, rode `npm run test:e2e`. Usa o Microsoft Edge instalado (Chrome quando `CI` estiver definida), sem `playwright install`.
Login padrão: `admin@gestaodecompras.com.br` / `admin123`. Sobrescreva com `E2E_EMAIL`, `E2E_PASSWORD` e `E2E_BASE_URL`.
A API limita o login a 5 tentativas por minuto, e cada rodada faz duas: espere um minuto antes de rodar de novo.
Relatório em `playwright-report/`; capturas e traces das falhas em `test-results/`.

## Variáveis de ambiente

| Variável | Uso |
|---|---|
| `API_URL` | Endereço da API, visto pelo servidor do Next |
| `SESSION_COOKIE_SECURE` | `true` quando o painel for servido por HTTPS |
