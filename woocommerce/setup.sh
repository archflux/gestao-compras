#!/bin/sh
# Prepara a loja WooCommerce de teste. Pode ser executado de novo sem efeitos colaterais.
# Executado pelo serviço wp-setup do docker-compose.yml.
set -eu

wp_cli() {
    wp --path=/var/www/html --url="$WP_URL" "$@"
}

ensure_page() {
    # uso: ensure_page <slug> <título> <conteúdo> <opção de página do WooCommerce>
    page_id=$(wp_cli post list --post_type=page --name="$1" --post_status=any --format=ids)
    page_id=${page_id%% *}
    if [ -z "$page_id" ]; then
        page_id=$(wp_cli post create --post_type=page --post_status=publish \
            --post_name="$1" --post_title="$2" --post_content="$3" --porcelain)
    fi
    wp_cli option update "$4" "$page_id"
}

echo "Aguardando banco de dados..."
tentativas=0
until php -r 'mysqli_report(MYSQLI_REPORT_OFF); exit(@mysqli_connect(getenv("WORDPRESS_DB_HOST"), getenv("WORDPRESS_DB_USER"), getenv("WORDPRESS_DB_PASSWORD"), getenv("WORDPRESS_DB_NAME")) ? 0 : 1);'; do
    tentativas=$((tentativas + 1))
    if [ "$tentativas" -ge 60 ]; then
        echo "Banco de dados indisponível." >&2
        exit 1
    fi
    sleep 2
done

if ! wp_cli core is-installed >/dev/null 2>&1; then
    echo "Instalando WordPress..."
    wp_cli core install \
        --title="Loja de teste" \
        --admin_user="$WP_ADMIN_USER" \
        --admin_password="$WP_ADMIN_PASSWORD" \
        --admin_email="$WP_ADMIN_EMAIL" \
        --skip-email
fi

# Aplicado a cada execução, para valer também em lojas já instaladas.
wp_cli option update blogname "Loja de Testes"
wp_cli option update blogdescription "Ambiente de teste da integração"
wp_cli language core install pt_BR --activate
wp_cli option update timezone_string America/Sao_Paulo
wp_cli rewrite structure '/%postname%/' --hard

if ! wp_cli plugin is-installed woocommerce; then
    echo "Instalando WooCommerce..."
    wp_cli plugin install woocommerce
fi
if ! wp_cli plugin is-active woocommerce; then
    wp_cli plugin activate woocommerce
fi

# Tema oficial do WooCommerce: tem tradução e não traz menus de exemplo.
# Confere a pasta em vez de `theme is-installed`, que logo após ativar o WooCommerce
# responde que o tema existe sem existir. Tenta o download de novo se falhar.
for tentativa in 1 2 3 4 5; do
    [ -d /var/www/html/wp-content/themes/storefront ] && break
    wp_cli theme install storefront || sleep 5
done
wp_cli theme activate storefront
wp_cli language plugin install woocommerce pt_BR
wp_cli language theme install storefront pt_BR

# Loja visível sem login, para testar o checkout.
wp_cli option update woocommerce_coming_soon no
wp_cli option update woocommerce_currency BRL
wp_cli option update woocommerce_default_country BR
wp_cli option update woocommerce_price_decimal_sep ','
wp_cli option update woocommerce_price_thousand_sep '.'
wp_cli option update woocommerce_currency_pos left_space
wp_cli option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
wp_cli option update woocommerce_cod_settings '{"enabled":"yes","title":"Pagamento na entrega"}' --format=json

# Páginas com shortcode: mantêm o checkout clássico (e não o checkout em blocos).
ensure_page carrinho "Carrinho" '[woocommerce_cart]' woocommerce_cart_page_id
ensure_page finalizar-compra "Finalizar compra" '[woocommerce_checkout]' woocommerce_checkout_page_id
ensure_page minha-conta "Minha conta" '[woocommerce_my_account]' woocommerce_myaccount_page_id
ensure_page loja "Loja" '' woocommerce_shop_page_id
# A página de loja já lista os produtos sozinha; com conteúdo, eles apareceriam duas vezes.
wp_cli post update "$(wp_cli option get woocommerce_shop_page_id)" --post_content=''

# A loja é a página inicial: sem isso, "/" mostraria a lista de publicações, que está vazia.
wp_cli option update show_on_front page
wp_cli option update page_on_front "$(wp_cli option get woocommerce_shop_page_id)"

# Páginas de exemplo em inglês criadas pela instalação: sairiam duplicadas no menu.
# Barra lateral e publicação de exemplo: conteúdo de blog, sem uso na loja.
wp_cli widget reset sidebar-1
hello=$(wp_cli post list --post_type=post --name=hello-world --post_status=any --format=ids)
if [ -n "$hello" ]; then
    wp_cli post delete $hello --force
fi

for slug in sample-page shop cart checkout my-account refund_returns; do
    ids=$(wp_cli post list --post_type=page --name="$slug" --post_status=any --format=ids)
    if [ -n "$ids" ]; then
        wp_cli post delete $ids --force
    fi
done

# Chave de leitura da REST API, usada pela conciliação do backend. Idempotente.
wp_cli eval-file /scripts/create-api-key.php

wp_cli eval-file /scripts/setup-store.php

echo "Configuração concluída. Loja: $WP_URL"
