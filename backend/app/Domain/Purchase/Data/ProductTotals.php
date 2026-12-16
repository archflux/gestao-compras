<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

use App\Domain\Shared\ValueObjects\Money;

final readonly class ProductTotals
{
    /** averageAmount: valor total do produto dividido pelo número de compras que o contêm. */
    public function __construct(
        public string $name,
        public int $quantity,
        public int $purchaseCount,
        public Money $totalAmount,
        public Money $averageAmount,
    ) {}
}
