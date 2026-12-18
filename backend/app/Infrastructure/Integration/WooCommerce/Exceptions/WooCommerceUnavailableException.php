<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce\Exceptions;

use RuntimeException;

/**
 * A loja WooCommerce não respondeu ou devolveu erro. A mensagem nunca traz a URL da requisição,
 * porque ela carrega a chave e o segredo da API na query string.
 */
final class WooCommerceUnavailableException extends RuntimeException {}
