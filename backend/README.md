# API de Compras

Laravel 13 sobre PHP 8.5 e PostgreSQL 18. Para subir o ambiente, veja o [README da raiz](../README.md).

## Organização

| Pasta | Conteúdo |
|---|---|
| `app/Domain` | Entidades, objetos de valor, DTOs e interfaces; sem dependência de banco ou HTTP |
| `app/Application` | Implementações dos serviços |
| `app/Infrastructure/Persistence` | Modelos Eloquent, repositórios e filtros |
| `app/Infrastructure/Integration` | Adaptador do WooCommerce |
| `app/Http` | Controllers, validações e recursos de resposta |
| `app/Providers/DomainServiceProvider.php` | Ligação entre interfaces e implementações |

Os contratos HTTP estão em [docs/api.md](../docs/api.md).

## Comandos

```bash
docker compose exec api php artisan test
docker compose exec api ./vendor/bin/pint --test
docker compose exec api php artisan integration:token minha-integracao
docker compose exec api php artisan migrate:fresh --seed
docker compose logs -f api
```

`integration:token` imprime um token com permissão de registrar compras. O último `migrate:fresh` apaga todos os dados.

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

## Imagem de produção

```bash
docker build --target production -f docker/Dockerfile .
```

A imagem não contém dependências de desenvolvimento. Migrações e cache de configuração devem rodar na implantação.
