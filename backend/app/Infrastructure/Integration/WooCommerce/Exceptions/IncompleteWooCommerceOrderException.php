<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce\Exceptions;

use RuntimeException;

/**
 * Pedido do WooCommerce sem dado obrigatório ou com dado que não passa na validação.
 * A mensagem cita apenas o nome do campo, nunca o valor, para não expor dados pessoais em logs.
 */
final class IncompleteWooCommerceOrderException extends RuntimeException
{
    public static function missing(string $field): self
    {
        return new self("Pedido do WooCommerce sem o campo obrigatório: {$field}.");
    }

    public static function invalid(string $field): self
    {
        return new self("Pedido do WooCommerce com valor inválido: {$field}.");
    }
}
