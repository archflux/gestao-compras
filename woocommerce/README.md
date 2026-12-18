# WooCommerce de teste

Loja WooCommerce local que envia pedidos para a API por webhook. Os serviços só sobem com o perfil `woocommerce`.

## Sobre

É o e-commerce de teste que serve de origem de compras para o sistema, atendendo ao requisito de integração com uma plataforma aberta. Não faz parte do produto: existe para demonstrar e testar a integração de ponta a ponta.

- Reúne a loja (WordPress, WooCommerce e tema Storefront), um banco MariaDB próprio e um serviço de configuração (`wp-setup`) que deixa tudo pronto na primeira subida.
- Vende produtos de exemplo, com CPF obrigatório no checkout, porque a API precisa dele para identificar o cliente.
- A cada pedido criado ou atualizado, envia um webhook assinado (HMAC) para a API. A API só registra pedidos em processamento ou concluídos, com o código `WC-<número>`, e ignora um pedido já registrado.

Interage com a API (`backend/`) pela rede interna do Docker, em `http://nginx/api/v1/integrations/woocommerce/orders`. As compras registradas aparecem no painel (`frontend/`). A loja usa o MariaDB, e a API usa o PostgreSQL: os bancos são separados.

## Subir a loja

Na raiz do projeto:

```sh
cp .env.example .env   # só na primeira vez
docker compose --profile woocommerce up -d
docker compose --profile woocommerce logs -f wp-setup   # aguarde "Configuração concluída"
```

- Loja: http://localhost:8089 (porta definida em `WOO_PORT`)
- Administração: http://localhost:8089/wp-admin, com `WP_ADMIN_USER` e `WP_ADMIN_PASSWORD` do `.env`

O `wp-setup` é idempotente: pode ser executado de novo sem duplicar páginas, produtos ou webhooks.

## Pedido de demonstração

Com a API no ar, execute na raiz do projeto:

```sh
docker compose --profile woocommerce run --rm --entrypoint wp wp-setup --path=/var/www/html --url=http://localhost:8089 eval-file /scripts/create-demo-order.php
```

Em Linux, macOS ou WSL, o atalho é `sh woocommerce/create-order.sh`.

O script cria um pedido com CPF 529.982.247-25, marca como `processing` e dispara o webhook `order.updated`. A compra aparece em `GET /api/v1/purchases`.

## O que o setup configura

- WordPress em português, no fuso de São Paulo, com WooCommerce, tema Storefront e moeda BRL.
- Checkout clássico (páginas com shortcode), pagamento na entrega e CPF obrigatório, salvo em `_billing_cpf`.
- Produtos virtuais de exemplo: Camiseta, Caneca e Adesivo.
- Webhooks `order.created` e `order.updated` apontando para `http://nginx/api/v1/integrations/woocommerce/orders`, assinados com `WOOCOMMERCE_WEBHOOK_SECRET`. Veja em WooCommerce > Configurações > Avançado > Webhooks.

A mu-plugin `mu-plugins/sales-woocommerce.php` torna a entrega dos webhooks síncrona e libera o host interno `nginx`.

## Observações

- Para recomeçar a loja do zero, remova os volumes `purchases-dashboard_wp-data` e `purchases-dashboard_mariadb-data`. Não use `down -v`, que também apaga o banco da API.
- Se mudar `WOO_PORT` depois da instalação, ajuste a URL em Ajustes > Geral no wp-admin.
- Os scripts `.sh` rodam em Git Bash ou WSL no Windows.
