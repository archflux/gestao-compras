# Gestão de Compras

Serviço que registra compras, permite consultá-las, agrega os dados em um dashboard e recebe pedidos de uma loja WooCommerce.

Visão resumida: [docs/documento-projeto.md](docs/documento-projeto.md).

| Parte | Tecnologia | Documentação |
|---|---|---|
| API REST | Laravel 13, PHP 8.5, PostgreSQL 18, Sanctum | [backend/README.md](backend/README.md) |
| Painel | Next.js 16, React 19, Ant Design | [frontend/README.md](frontend/README.md) |
| E-commerce | WooCommerce com webhook assinado | [woocommerce/README.md](woocommerce/README.md) |

Documentação geral: [arquitetura (C4)](docs/arquitetura.md), [decisões técnicas](docs/decisoes.md) e [API](docs/api.md).

## Pré-requisito

Docker com Docker Compose. Não é preciso instalar PHP, Composer, Node ou banco.

## Como subir

```bash
docker compose up -d --build
```

A primeira execução baixa imagens e instala dependências; aguarde o serviço `api` ficar `healthy` (`docker compose ps`).

Na subida, se o banco não tiver compras e `APP_ENV=local`, o seeder cria 30 compras fictícias de demonstração (`DEMO-0001` a `DEMO-0030`). Para desligar, defina `SEED_DEMO_DATA=false` em `backend/.env`.

| Serviço | Endereço |
|---|---|
| Painel | http://localhost:3005 |
| API | http://localhost:8088/api/v1 |
| PostgreSQL | localhost:5440 |

Acesso ao painel (apenas para desenvolvimento local): `admin@gestaodecompras.com.br` / `admin123`.

Portas, senhas e o segredo do webhook podem ser alterados: copie `.env.example` para `.env` na raiz.

## Loja WooCommerce (integração)

```bash
docker compose --profile woocommerce up -d
```

Aguarde a configuração terminar (`docker compose --profile woocommerce logs -f wp-setup`) e crie um pedido de demonstração:

```bash
docker compose --profile woocommerce run --rm --entrypoint wp wp-setup --path=/var/www/html --url=http://localhost:8089 eval-file /scripts/create-demo-order.php
```

O pedido aparece na tela **Compras** com o código `WC-<número>`. A loja fica em http://localhost:8089.

## Como testar

```bash
docker compose exec api php artisan test
```

Os testes da API usam o banco separado `purchases_test`. No front-end (requer Node 24 ou superior):

```bash
cd frontend
npm ci
npm run lint
npm run typecheck
npm test
```

## Requisitos atendidos

| Requisito | Onde |
|---|---|
| Registrar compra, ignorando código repetido | `POST /api/v1/purchases` e tela Nova compra |
| Consultar com filtros | `GET /api/v1/purchases` e tela Compras |
| Dados agregados | `GET /api/v1/dashboard/*` e tela Dashboard |
| Front-end em React | `frontend/` |
| Integração com e-commerce | WooCommerce e `POST /api/v1/integrations/woocommerce/orders` |
| Laravel com banco de dados | `backend/`, PostgreSQL |

Diferenciais adotados: testes automatizados, Docker, documentação, camadas com domínio isolado, SOLID e padrões de projeto, GitHub Actions. Brokers, GraphQL e Command Bus ficaram de fora de propósito ([decisões](docs/decisoes.md)).

## Encerrar

```bash
docker compose --profile woocommerce down
```

Acrescente `-v` para apagar também os dados.
