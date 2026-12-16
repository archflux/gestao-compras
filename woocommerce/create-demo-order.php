<?php
/**
 * Cria um pedido de demonstração com CPF válido, marca como processing e dispara o webhook.
 * Executado por create-order.sh com: wp eval-file /scripts/create-demo-order.php
 */


$product = wc_get_product(wc_get_product_id_by_sku('CAMISETA'));

if (! $product) {
    echo "Produto CAMISETA não encontrado. Execute o setup antes.\n";
    exit(1);
}

$order = wc_create_order(['status' => 'pending', 'created_via' => 'demo-order']);
$order->add_product($product, 2);
$order->set_billing_first_name('Maria');
$order->set_billing_last_name('Demonstração');
$order->set_billing_email('maria@example.com');
$order->set_billing_country('BR');
$order->set_billing_state('SP');
$order->set_billing_city('São Paulo');
$order->set_billing_postcode('01310100');
$order->set_billing_address_1('Avenida Paulista, 1000');
$order->set_currency('BRL');
$order->set_payment_method('cod');
$order->set_payment_method_title('Pagamento na entrega');
$order->set_customer_note('Produto enviado por SEDEX');
$order->update_meta_data('_billing_cpf', '52998224725');
$order->calculate_totals();
// A mudança para processing é o que dispara o webhook order.updated.
$order->set_status('processing', 'Pedido de demonstração criado pelo script.');
$order->save();

echo "Pedido criado: WC-{$order->get_id()}, total R$ {$order->get_total()}, status {$order->get_status()}\n";
