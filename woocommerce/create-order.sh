#!/bin/sh
# Cria um pedido de demonstração na loja de teste; a mudança para processing dispara o webhook.
# Uso, na raiz do projeto, com a loja no ar: sh woocommerce/create-order.sh
set -eu

cd "$(dirname "$0")/.."

docker compose --profile woocommerce run --rm --entrypoint wp wp-setup \
    --path=/var/www/html --url="http://localhost:${WOO_PORT:-8089}" \
    eval-file /scripts/create-demo-order.php
