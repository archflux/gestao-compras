<?php

declare(strict_types=1);

namespace App\Domain\Purchase;

use App\Domain\Product\Product;
use App\Domain\Shared\ValueObjects\Money;
use InvalidArgumentException;

final readonly class PurchaseItem
{
    public function __construct(
        public Product $product,
        public int $quantity,
        public Money $unitPrice,
    ) {
        if ($quantity < 1) {
            throw new InvalidArgumentException('A quantidade deve ser maior que zero.');
        }
    }

    public function total(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}
