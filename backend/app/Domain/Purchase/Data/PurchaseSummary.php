<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

use App\Domain\Shared\ValueObjects\Money;

final readonly class PurchaseSummary
{
    public function __construct(
        public int $purchaseCount,
        public Money $totalAmount,
        public Money $averageAmount,
        public Money $totalDiscount,
        public Money $averageDiscount,
        public int $totalProductsQuantity,
        public Money $totalProductsValue,
        public Money $averageProductValue,
    ) {}
}
