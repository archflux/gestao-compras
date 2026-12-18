# WooCommerce de teste

Loja WooCommerce local que envia pedidos para a API por webhook. Sobe junto com o restante do ambiente, no `docker compose up`.

## Sobre

É o e-commerce de teste que serve de origem de compras para o sistema, atendendo ao requisito de integração com uma plataforma aberta. Não faz parte do produto: existe para demonstrar e testar a integração de ponta a ponta.

- Reúne a loja (WordPress, WooCommerce e tema Storefront), um banco MariaDB próprio e um serviço de configuração (`wp-setup`) que deixa tudo pronto na primeira subida.
- Vende produtos de exemplo, com CPF obrigatório no checkout, porque a API precisa dele para identificar o cliente.
- A cada pedido criado ou atualizado, envia um webhook assinado (HMAC) para a API. A API só registra pedidos em processamento ou concluídos, com o código `WC-<número>`, e ignora um pedido já registrado.

Interage com a API (`backend/`) pela rede interna do Docker, em `http://nginx/api/v1/integrations/woocommerce/orders`. As compras registradas aparecem no painel (`frontend/`). A loja usa o MariaDB, e a API usa o PostgreSQL: os bancos são separados.

## Subir a loja

A loja sobe com o `docker compose up -d --build` da raiz, sem passo extra. Para acompanhar a configuração:

```sh
docker compose logs -f wp-setup   # aguarde "Configuração concluída"
```

- Loja: http://localhost:8089 (porta definida em `WOO_PORT`)
- Administração: http://localhost:8089/wp-admin, com `WP_ADMIN_USER` e `WP_ADMIN_PASSWORD` do `.env` (padrão de desenvolvimento: `admin` / `wp-admin-local-123`)

O `wp-setup` é idempotente: pode ser executado de novo sem duplicar páginas, produtos ou webhooks.

## Pedido de demonstração

Com a API no ar, execute na raiz do projeto:

```sh
docker compose run --rm --entrypoint wp wp-setup --path=/var/www/html --url=http://localhost:8089 eval-file /scripts/create-demo-order.php
```

Em Linux, macOS ou WSL, o atalho é `sh woocommerce/create-order.sh`.

O script cria um pedido com CPF 529.982.247-25, marca como `processing` e dispara o webhook `order.updated`. A compra aparece em `GET /api/v1/purchases`.

## O que o setup configura

- WordPress em português, no fuso de São Paulo, com WooCommerce, tema Storefront e moeda BRL.
- Checkout clássico (páginas com shortcode), pagamento na entrega e CPF obrigatório, salvo em `_billing_cpf`.
- Produtos virtuais de exemplo: Camiseta, Caneca e Adesivo.
- Webhooks `order.created` e `order.updated` apontando para `http://nginx/api/v1/integrations/woocommerce/orders`, assinados com `WOOCOMMERCE_WEBHOOK_SECRET`. Veja em WooCommerce > Configurações > Avançado > Webhooks.

A mu-plugin `mu-plugins/sales-woocommerce.php` torna a entrega dos webhooks síncrona, libera o host interno `nginx`, impede que o WooCommerce desative o webhook após falhas seguidas e autentica a leitura da REST API pela rede interna (host `wordpress`).

## Conciliação de pedidos

O WooCommerce não reenvia um webhook que falhou. Por isso a API consulta a loja de tempos em tempos e registra o que não chegou:

- O comando `woocommerce:reconcile` consulta, pela REST API da loja, os pedidos `processing` e `completed` alterados nas últimas 24 horas (`WOOCOMMERCE_RECONCILE_WINDOW_MINUTES`) e registra os que ainda não existem. É seguro repetir: o código `WC-<número>` evita duplicar.
- O serviço `scheduler` executa o comando a cada 5 minutos.
- O `wp-setup` cria uma chave de leitura da REST API com os valores de `WOOCOMMERCE_CONSUMER_KEY` e `WOOCOMMERCE_CONSUMER_SECRET` do `.env`. Os padrões servem só para desenvolvimento local.

Para ver funcionando, na raiz do projeto:

```sh
docker compose stop nginx api
docker compose run --rm --entrypoint wp wp-setup --path=/var/www/html --url=http://localhost:8089 eval-file /scripts/create-demo-order.php
docker compose up -d nginx api
docker compose exec api php artisan woocommerce:reconcile
```

A compra aparece na tela **Compras**, mesmo com a API fora do ar na hora do pedido. Sem executar o comando, o `scheduler` a registra em até 5 minutos.

## Observações

- Para recomeçar a loja do zero, remova os volumes `purchases-dashboard_wp-data` e `purchases-dashboard_mariadb-data`. Não use `down -v`, que também apaga o banco da API.
- Se mudar `WOO_PORT` depois da instalação, ajuste a URL em Ajustes > Geral no wp-admin.
- Os scripts `.sh` rodam em Git Bash ou WSL no Windows.
