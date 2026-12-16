<?php

declare(strict_types=1);

namespace App\Domain\Purchase;

use App\Domain\Customer\Customer;
use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class Purchase
{
    /** @param list<PurchaseItem> $items */
    public function __construct(
        public string $referenceCode,
        public Money $amount,
        public Money $discount,
        public DateTimeImmutable $purchasedAt,
        public Customer $customer,
        public array $items,
        public ?string $notes = null,
        public ?int $id = null,
    ) {
        if (trim($referenceCode) === '') {
            throw new InvalidArgumentException('O código de referência é obrigatório.');
        }

        if ($items === []) {
            throw new InvalidArgumentException('A compra deve ter ao menos um produto.');
        }
    }

    public function productsTotal(): Money
    {
        return array_reduce(
            $this->items,
            static fn (Money $total, PurchaseItem $item): Money => $total->add($item->total()),
            Money::fromCents(0),
        );
    }
}
