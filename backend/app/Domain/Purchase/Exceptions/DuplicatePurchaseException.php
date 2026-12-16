<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Exceptions;

use RuntimeException;

final class DuplicatePurchaseException extends RuntimeException
{
    public function __construct(public readonly string $referenceCode)
    {
        parent::__construct("Já existe uma compra com o código de referência {$referenceCode}.");
    }
}
