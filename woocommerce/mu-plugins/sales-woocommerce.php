<?php
/**
 * Plugin Name: Integração WooCommerce (ambiente de teste)
 * Description: CPF obrigatório no checkout clássico, webhooks síncronos e sem desativação por falhas, acesso ao host interno nginx e leitura da REST API pela rede interna (host wordpress).
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

const LOJA_INTERNAL_API_HOST = 'nginx';
const LOJA_INTERNAL_STORE_HOST = 'wordpress';

add_filter('woocommerce_billing_fields', 'loja_add_cpf_billing_field', 25);
add_action('woocommerce_after_checkout_validation', 'loja_validate_cpf', 10, 2);
add_action('woocommerce_checkout_create_order', 'loja_store_cpf_on_order', 10, 2);

// Com entrega assíncrona, o webhook dependeria do WP-Cron e não chegaria ao endpoint durante a demonstração.
add_filter('woocommerce_webhook_deliver_async', '__return_false');

// A conciliação do backend recupera os pedidos que falharam; sem este filtro, o WooCommerce desativa o webhook após 5 falhas seguidas.
add_filter('woocommerce_max_webhook_delivery_failures', 'loja_webhook_failure_limit');

// O WooCommerce aceita consumer_key e consumer_secret na URL só em HTTPS; a conciliação chama a loja por HTTP na rede interna.
add_filter('determine_current_user', 'loja_authenticate_internal_api_key', 20);

add_filter('http_request_host_is_external', 'loja_allow_internal_api_host', 10, 2);
add_filter('http_allowed_safe_ports', 'loja_allow_internal_api_port', 10, 2);

function loja_add_cpf_billing_field(array $fields): array
{
    $fields['billing_cpf'] = [
        'label' => 'CPF',
        'placeholder' => '000.000.000-00',
        'required' => true,
        'type' => 'text',
        'class' => ['form-row-wide'],
        'priority' => 25,
        'clear' => true,
    ];

    return $fields;
}

function loja_validate_cpf(array $data, WP_Error $errors): void
{
    $cpf = (string) ($data['billing_cpf'] ?? '');

    // Campo vazio já é barrado pela obrigatoriedade do próprio WooCommerce.
    if ($cpf !== '' && ! loja_cpf_is_valid($cpf)) {
        $errors->add('billing_cpf_invalid', 'Informe um CPF válido.');
    }
}

function loja_store_cpf_on_order(WC_Order $order, array $data): void
{
    $digits = preg_replace('/\D/', '', (string) ($data['billing_cpf'] ?? '')) ?? '';

    $order->update_meta_data('_billing_cpf', $digits);
}

function loja_allow_internal_api_host(bool $isExternal, string $host): bool
{
    return $host === LOJA_INTERNAL_API_HOST ? true : $isExternal;
}

function loja_allow_internal_api_port(array $ports, string $host): array
{
    if ($host === LOJA_INTERNAL_API_HOST && ! in_array(80, $ports, true)) {
        $ports[] = 80;
    }

    return $ports;
}

function loja_webhook_failure_limit(): int
{
    return 1000000;
}

/**
 * Autentica a leitura da REST API do WooCommerce com a chave informada na URL, em HTTP.
 *
 * Vale só para o host interno da loja, para GET/HEAD e para chaves com permissão de leitura.
 * Qualquer outro caso devolve o usuário que já estava definido, sem alterar a autenticação do WooCommerce.
 */
function loja_authenticate_internal_api_key($userId)
{
    if (! empty($userId) || ! loja_is_internal_store_request()) {
        return $userId;
    }

    if (! in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return $userId;
    }

    $consumerKey = sanitize_text_field((string) ($_GET['consumer_key'] ?? ''));
    $consumerSecret = (string) ($_GET['consumer_secret'] ?? '');

    if ($consumerKey === '' || $consumerSecret === '') {
        return $userId;
    }

    global $wpdb;

    $key = $wpdb->get_row($wpdb->prepare(
        "SELECT user_id, permissions, consumer_secret FROM {$wpdb->prefix}woocommerce_api_keys WHERE consumer_key = %s",
        wc_api_hash($consumerKey)
    ));

    if (! $key || ! in_array($key->permissions, ['read', 'read_write'], true)) {
        return $userId;
    }

    if (! hash_equals((string) $key->consumer_secret, $consumerSecret)) {
        return $userId;
    }

    return (int) $key->user_id;
}

function loja_is_internal_store_request(): bool
{
    $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
    $route = (string) ($_GET['rest_route'] ?? '');

    return $host === LOJA_INTERNAL_STORE_HOST && str_starts_with($route, '/wc/');
}

function loja_cpf_is_valid(string $cpf): bool
{
    $digits = preg_replace('/\D/', '', $cpf) ?? '';

    if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits) === 1) {
        return false;
    }

    foreach ([9, 10] as $length) {
        $sum = 0;
        for ($i = 0; $i < $length; $i++) {
            $sum += (int) $digits[$i] * ($length + 1 - $i);
        }
        if ((int) $digits[$length] !== ($sum * 10) % 11 % 10) {
            return false;
        }
    }

    return true;
}
