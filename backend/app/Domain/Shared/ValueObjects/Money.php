<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use InvalidArgumentException;

final readonly class Money
{
    private function __construct(public int $cents) {}

    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('O valor monetário não pode ser negativo.');
        }

        return new self($cents);
    }

    public static function fromDecimal(int|float|string $value): self
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Valor monetário inválido.');
        }

        return self::fromCents((int) round((float) $value * 100));
    }

    public function multiply(int $quantity): self
    {
        return self::fromCents($this->cents * $quantity);
    }

    public function add(self $other): self
    {
        return self::fromCents($this->cents + $other->cents);
    }

    public function toDecimal(): float
    {
        return $this->cents / 100;
    }
}
