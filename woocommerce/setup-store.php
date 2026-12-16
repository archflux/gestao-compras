<?php
/**
 * Cria os produtos de demonstração e os webhooks order.created e order.updated.
 * Executado pelo setup.sh com: wp eval-file /scripts/setup-store.php
 */


const LOJA_WEBHOOK_URL = 'http://nginx/api/v1/integrations/woocommerce/orders';

/** Devolve o webhook do tópico e apaga cópias repetidas. */
function loja_find_webhook(string $topic): ?WC_Webhook
{
    $found = null;

    // Webhooks ficam em tabela própria do WooCommerce, não em posts.
    foreach (WC_Data_Store::load('webhook')->get_webhooks_ids() as $id) {
        $webhook = new WC_Webhook((int) $id);
        if ($webhook->get_topic() !== $topic || $webhook->get_delivery_url() !== LOJA_WEBHOOK_URL) {
            continue;
        }

        if ($found === null) {
            $found = $webhook;
        } else {
            $webhook->delete(true);
        }
    }

    return $found;
}

$products = [
    ['sku' => 'CAMISETA', 'name' => 'Camiseta', 'price' => '79.90'],
    ['sku' => 'CANECA', 'name' => 'Caneca', 'price' => '39.90'],
    ['sku' => 'ADESIVO', 'name' => 'Adesivo', 'price' => '9.90'],
];

foreach ($products as $data) {
    $productId = wc_get_product_id_by_sku($data['sku']);
    $product = $productId > 0 ? wc_get_product($productId) : new WC_Product_Simple();

    $product->set_name($data['name']);
    $product->set_sku($data['sku']);
    $product->set_regular_price($data['price']);
    // Produto virtual: o checkout de teste funciona sem método de envio configurado.
    $product->set_virtual(true);
    $product->set_status('publish');
    $product->save();

    echo "Produto pronto: {$data['name']}\n";
}

$admin = get_user_by('login', (string) getenv('WP_ADMIN_USER'));
$userId = $admin ? (int) $admin->ID : 1;

foreach (['order.created', 'order.updated'] as $topic) {
    $webhook = loja_find_webhook($topic) ?? new WC_Webhook();

    $webhook->set_name("Compras {$topic}");
    $webhook->set_user_id($userId);
    $webhook->set_topic($topic);
    $webhook->set_delivery_url(LOJA_WEBHOOK_URL);
    $webhook->set_secret((string) getenv('WOOCOMMERCE_WEBHOOK_SECRET'));
    // Versão 3 da API REST: o payload traz meta_data, necessário para ler o CPF.
    $webhook->set_api_version(3);
    $webhook->set_status('active');
    $webhook->save();

    echo "Webhook pronto: {$topic}\n";
}
