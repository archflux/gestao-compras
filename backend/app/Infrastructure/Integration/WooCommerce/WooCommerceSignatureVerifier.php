<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce;

/**
 * Valida o cabeçalho X-WC-Webhook-Signature: base64(HMAC-SHA256(corpo bruto, segredo)).
 * Sem segredo configurado, nenhuma assinatura é aceita.
 */
final class WooCommerceSignatureVerifier
{
    public function isValid(string $rawBody, ?string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $rawBody, $secret, true));

        return hash_equals($expected, $signature);
    }
}
