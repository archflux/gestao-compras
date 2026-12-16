<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Shared\ValueObjects\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_from_decimal_converte_para_centavos(): void
    {
        $this->assertSame(15000, Money::fromDecimal('150.00')->cents);
        $this->assertSame(8010, Money::fromDecimal(80.10)->cents);
        $this->assertSame(10, Money::fromDecimal('0.1')->cents);
    }

    public function test_from_decimal_rejeita_valor_nao_numerico(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromDecimal('abc');
    }

    public function test_nao_aceita_valor_negativo(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromDecimal('-5');
    }

    public function test_multiply_e_add_operam_em_centavos(): void
    {
        $total = Money::fromCents(8000)->multiply(2)->add(Money::fromCents(500));

        $this->assertSame(16500, $total->cents);
    }

    public function test_to_decimal_devolve_valor_em_reais(): void
    {
        $this->assertSame(150.0, Money::fromCents(15000)->toDecimal());
    }
}
