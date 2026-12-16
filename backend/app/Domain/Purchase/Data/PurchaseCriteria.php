<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;

final readonly class PurchaseCriteria
{
    public function __construct(
        public ?string $referenceCode = null,
        public ?string $customerName = null,
        public ?string $customerEmail = null,
        public ?string $customerCpf = null,
        public ?DateTimeImmutable $dateFrom = null,
        public ?DateTimeImmutable $dateTo = null,
        public ?Money $amountMin = null,
        public ?Money $amountMax = null,
    ) {}
}
