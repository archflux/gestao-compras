# API de Compras

Laravel 13 sobre PHP 8.5 e PostgreSQL 18. Para subir o ambiente, veja o [README da raiz](../README.md).

## Sobre

É o núcleo do sistema: uma API REST que guarda as compras e responde às consultas do painel.

- **Registra compras** com código de referência, valor, desconto, data, cliente (nome, e-mail e CPF), produtos e observações. Um segundo envio com o mesmo código de referência é ignorado, sem duplicar a compra.
- **Consulta compras** com filtros por código, cliente, data e valor, com paginação.
- **Agrega os dados** do dashboard: quantidade, totais e médias de compras, descontos e produtos, também por cliente e por produto.
- **Autentica** quem usa a API com login e token (Sanctum), com permissões separadas de leitura e escrita.
- **Recebe pedidos da loja** WooCommerce por webhook assinado e os registra pelo mesmo serviço usado pelo painel.
- **Concilia com a loja:** a cada 5 minutos busca os pedidos recentes e registra os que o webhook não entregou, por exemplo quando a API ficou fora do ar.

Interage com o PostgreSQL, onde grava tudo; com o painel (`frontend/`), que consome a API; e com a loja de teste (`woocommerce/`), que envia os pedidos.

| Método e rota | Função | Acesso |
|---|---|---|
| `POST /api/v1/auth/login` | Login; devolve o token | Público, 5 tentativas por minuto |
| `GET /api/v1/auth/me` | Usuário do token atual | Token |
| `POST /api/v1/auth/logout` | Revoga o token atual | Token |
| `POST /api/v1/purchases` | Registra uma compra | Token com `purchases:write` |
| `GET /api/v1/purchases` | Lista compras com filtros | Token com `purchases:read` |
| `GET /api/v1/dashboard/summary` | Indicadores gerais | Token com `purchases:read` |
| `GET /api/v1/dashboard/customers` | Totais por cliente | Token com `purchases:read` |
| `GET /api/v1/dashboard/products` | Totais por produto | Token com `purchases:read` |
| `POST /api/v1/integrations/woocommerce/orders` | Webhook de pedidos da loja | Assinatura HMAC |

A listagem e o dashboard aceitam os mesmos filtros: `reference_code`, `customer_name`, `customer_email`, `customer_cpf`, `date_from`, `date_to` (formato `AAAA-MM-DD`; a final não pode ser anterior à inicial), `amount_min`, `amount_max`, `page` e `per_page`.

## Organização

| Pasta | Conteúdo |
|---|---|
| `app/Domain` | Entidades, objetos de valor, DTOs e interfaces; sem dependência de banco ou HTTP |
| `app/Application` | Implementações dos serviços |
| `app/Infrastructure/Persistence` | Modelos Eloquent, repositórios e filtros |
| `app/Infrastructure/Integration` | Adaptador do WooCommerce |
| `app/Http` | Controllers, validações e recursos de resposta |
| `app/Providers/DomainServiceProvider.php` | Ligação entre interfaces e implementações |

## Comandos

```bash
docker compose exec api php artisan test
docker compose exec api ./vendor/bin/pint --test
docker compose exec api php artisan integration:token minha-integracao
docker compose exec api php artisan woocommerce:reconcile
docker compose exec api php artisan migrate:fresh --seed
docker compose logs -f api
```

`woocommerce:reconcile` busca na loja os pedidos que o webhook não entregou e os registra (opção `--minutes=N` muda a janela). Ele roda sozinho a cada 5 minutos no serviço `scheduler`. `integration:token` imprime um token com permissão de registrar compras. O último `migrate:fresh` apaga todos os dados.

## Variáveis de ambiente

Modelo em [.env.example](.env.example). No Docker, o arquivo `.env` é criado na primeira subida.

| Variável | Uso |
|---|---|
| `DB_*` | Conexão com o PostgreSQL |
| `APP_TIMEZONE` | Fuso usado nos filtros por data |
| `SANCTUM_EXPIRATION` | Validade do token de login, em minutos |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Usuário criado pelo seeder |
| `SEED_DEMO_DATA` | `true` (padrão) cria compras fictícias no seeder, só em `APP_ENV=local` e com banco sem compras |
| `WOOCOMMERCE_WEBHOOK_SECRET` | Segredo da assinatura do webhook |
| `WOOCOMMERCE_API_URL`, `WOOCOMMERCE_CONSUMER_KEY`, `WOOCOMMERCE_CONSUMER_SECRET` | Acesso de leitura à REST API da loja, usado pela conciliação; sem eles a conciliação não faz nada |
| `WOOCOMMERCE_RECONCILE_WINDOW_MINUTES` | Janela de pedidos revisada a cada conciliação (padrão 1440) |

## Imagem de produção

```bash
docker build --target production -f docker/Dockerfile .
```

A imagem não contém dependências de desenvolvimento. Migrações e cache de configuração devem rodar na implantação.
