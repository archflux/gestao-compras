<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Customer\Customer;
use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Customer\ValueObjects\Email;
use App\Domain\Product\Product;
use App\Domain\Purchase\Purchase;
use App\Domain\Purchase\PurchaseItem;
use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PurchaseTest extends TestCase
{
    public function test_products_total_soma_quantidade_vezes_preco_unitario(): void
    {
        $purchase = $this->purchase([
            new PurchaseItem(new Product('Camiseta'), 2, Money::fromCents(8000)),
            new PurchaseItem(new Product('Meia'), 5, Money::fromCents(1000)),
        ]);

        $this->assertSame(21000, $purchase->productsTotal()->cents);
    }

    public function test_valor_informado_nao_e_recalculado_a_partir_dos_itens(): void
    {
        $purchase = $this->purchase(
            [new PurchaseItem(new Product('Camiseta'), 2, Money::fromCents(8000))],
            amountCents: 20000,
        );

        $this->assertSame(20000, $purchase->amount->cents);
        $this->assertSame(16000, $purchase->productsTotal()->cents);
    }

    public function test_rejeita_compra_sem_produtos(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->purchase([]);
    }

    public function test_rejeita_codigo_de_referencia_vazio(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->purchase(
            [new PurchaseItem(new Product('Camiseta'), 1, Money::fromCents(8000))],
            referenceCode: '  ',
        );
    }

    public function test_item_exige_quantidade_maior_que_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PurchaseItem(new Product('Camiseta'), 0, Money::fromCents(8000));
    }

    /** @param list<PurchaseItem> $items */
    private function purchase(array $items, string $referenceCode = 'ABC-1', int $amountCents = 15000): Purchase
    {
        return new Purchase(
            referenceCode: $referenceCode,
            amount: Money::fromCents($amountCents),
            discount: Money::fromCents(0),
            purchasedAt: new DateTimeImmutable('2026-12-01T10:30:00-03:00'),
            customer: new Customer(
                name: 'Maria',
                email: Email::fromString('maria@example.com'),
                cpf: Cpf::fromString('52998224725'),
            ),
            items: $items,
        );
    }
}
