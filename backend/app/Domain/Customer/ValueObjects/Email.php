<?php

declare(strict_types=1);

namespace App\Domain\Customer\ValueObjects;

use InvalidArgumentException;

final readonly class Email
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        $value = mb_strtolower(trim($raw));

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('E-mail inválido.');
        }

        return new self($value);
    }
}
