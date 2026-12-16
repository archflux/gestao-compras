<?php
/**
 * Plugin Name: Integração WooCommerce (ambiente de teste)
 * Description: CPF obrigatório no checkout clássico, webhooks síncronos e acesso ao host interno nginx.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

const LOJA_INTERNAL_API_HOST = 'nginx';

add_filter('woocommerce_billing_fields', 'loja_add_cpf_billing_field', 25);
add_action('woocommerce_after_checkout_validation', 'loja_validate_cpf', 10, 2);
add_action('woocommerce_checkout_create_order', 'loja_store_cpf_on_order', 10, 2);

// Com entrega assíncrona, o webhook dependeria do WP-Cron e não chegaria ao endpoint durante a demonstração.
add_filter('woocommerce_webhook_deliver_async', '__return_false');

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
