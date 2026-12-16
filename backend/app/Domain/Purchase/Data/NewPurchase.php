<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

use DateTimeImmutable;

final readonly class NewPurchase
{
    /**
     * @param  array{name: string, email: string, cpf: string}  $customer
     * @param  list<array{name: string, quantity: int, unit_price: int|float|string}>  $products
     */
    public function __construct(
        public string $referenceCode,
        public int|float|string $amount,
        public int|float|string $discount,
        public DateTimeImmutable $purchasedAt,
        public array $customer,
        public array $products,
        public ?string $notes = null,
    ) {}
}
