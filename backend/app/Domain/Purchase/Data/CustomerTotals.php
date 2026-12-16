<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

use App\Domain\Shared\ValueObjects\Money;

final readonly class CustomerTotals
{
    public function __construct(
        public string $name,
        public string $email,
        public string $cpf,
        public int $purchaseCount,
        public Money $totalAmount,
        public Money $averageAmount,
    ) {}
}
