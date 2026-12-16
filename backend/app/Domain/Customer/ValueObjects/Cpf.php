<?php

declare(strict_types=1);

namespace App\Domain\Customer\ValueObjects;

use InvalidArgumentException;

final readonly class Cpf
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        $digits = self::onlyDigits($raw);

        if (! self::isValid($digits)) {
            throw new InvalidArgumentException('CPF inválido.');
        }

        return new self($digits);
    }

    public static function onlyDigits(string $raw): string
    {
        return preg_replace('/\D/', '', $raw) ?? '';
    }

    public static function isValid(string $raw): bool
    {
        $digits = self::onlyDigits($raw);

        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        foreach ([9, 10] as $length) {
            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $digits[$i] * ($length + 1 - $i);
            }
            if ((int) $digits[$length] !== ($sum * 10) % 11 % 10) {
                return false;
            }
        }

        return true;
    }
}
