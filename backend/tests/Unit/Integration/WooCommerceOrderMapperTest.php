<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use App\Infrastructure\Integration\WooCommerce\Exceptions\IncompleteWooCommerceOrderException;
use App\Infrastructure\Integration\WooCommerce\WooCommerceOrderMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WooCommerceOrderMapperTest extends TestCase
{
    public function test_maps_paid_order_to_new_purchase(): void
    {
        $purchase = (new WooCommerceOrderMapper)->toNewPurchase(self::paidOrder());

        $this->assertSame('WC-1001', $purchase->referenceCode);
        $this->assertSame('150.00', $purchase->amount);
        $this->assertSame('10.00', $purchase->discount);
        $this->assertSame('2026-12-01T13:30:00+00:00', $purchase->purchasedAt->format(DATE_ATOM));
        $this->assertSame('Produto enviado por SEDEX', $purchase->notes);
        $this->assertSame(
            ['name' => 'Maria Silva', 'email' => 'maria@example.com', 'cpf' => '52998224725'],
            $purchase->customer,
        );
        $this->assertSame(
            [['name' => 'Camiseta', 'quantity' => 2, 'unit_price' => '80.00']],
            $purchase->products,
        );
    }

    public function test_reads_cpf_from_billing_cpf_meta_key(): void
    {
        $order = self::paidOrder();
        $order['meta_data'] = [['id' => 9, 'key' => 'billing_cpf', 'value' => '52998224725']];

        $purchase = (new WooCommerceOrderMapper)->toNewPurchase($order);

        $this->assertSame('52998224725', $purchase->customer['cpf']);
    }

    public function test_unit_price_is_rounded_to_cents(): void
    {
        $order = self::paidOrder();
        $order['line_items'] = [['name' => 'Adesivo', 'quantity' => 3, 'subtotal' => '100.00']];

        $purchase = (new WooCommerceOrderMapper)->toNewPurchase($order);

        $this->assertSame('33.33', $purchase->products[0]['unit_price']);
    }

    public function test_notes_are_null_when_customer_note_is_blank_and_name_has_no_last_name(): void
    {
        $order = self::paidOrder();
        $order['customer_note'] = '   ';
        $order['billing'] = ['first_name' => 'Maria', 'last_name' => '', 'email' => 'maria@example.com'];

        $purchase = (new WooCommerceOrderMapper)->toNewPurchase($order);

        $this->assertNull($purchase->notes);
        $this->assertSame('Maria', $purchase->customer['name']);
    }

    #[DataProvider('incompletePayloads')]
    public function test_rejects_incomplete_or_invalid_payload(array $order): void
    {
        $this->expectException(IncompleteWooCommerceOrderException::class);

        (new WooCommerceOrderMapper)->toNewPurchase($order);
    }

    public function test_error_message_does_not_expose_personal_data(): void
    {
        $order = self::paidOrder();
        $order['meta_data'][0]['value'] = '529.982.247-26';

        try {
            (new WooCommerceOrderMapper)->toNewPurchase($order);
            $this->fail('Era esperada a exceção de CPF inválido.');
        } catch (IncompleteWooCommerceOrderException $exception) {
            $this->assertStringContainsString('CPF', $exception->getMessage());
            $this->assertDoesNotMatchRegularExpression('/\d/', $exception->getMessage());
        }
    }

    /** @return iterable<string, array{0: array<string, mixed>}> */
    public static function incompletePayloads(): iterable
    {
        $order = self::paidOrder();

        $withoutCpf = $order;
        $withoutCpf['meta_data'] = [];
        yield 'CPF ausente' => [$withoutCpf];

        $invalidCpf = $order;
        $invalidCpf['meta_data'][0]['value'] = '529.982.247-26';
        yield 'CPF com dígito verificador inválido' => [$invalidCpf];

        $withoutEmail = $order;
        $withoutEmail['billing']['email'] = '';
        yield 'e-mail ausente' => [$withoutEmail];

        $badEmail = $order;
        $badEmail['billing']['email'] = 'maria@@example';
        yield 'e-mail inválido' => [$badEmail];

        $withoutBilling = $order;
        unset($withoutBilling['billing']);
        yield 'cobrança ausente' => [$withoutBilling];

        $withoutId = $order;
        unset($withoutId['id']);
        yield 'código do pedido ausente' => [$withoutId];

        $withoutDate = $order;
        unset($withoutDate['date_created_gmt']);
        yield 'data ausente' => [$withoutDate];

        $invalidDate = $order;
        $invalidDate['date_created_gmt'] = 'data-quebrada';
        yield 'data inválida' => [$invalidDate];

        $withoutItems = $order;
        $withoutItems['line_items'] = [];
        yield 'sem produtos' => [$withoutItems];

        $zeroQuantity = $order;
        $zeroQuantity['line_items'][0]['quantity'] = 0;
        yield 'quantidade zero' => [$zeroQuantity];

        $withoutTotal = $order;
        unset($withoutTotal['total']);
        yield 'total ausente' => [$withoutTotal];
    }

    /** @return array<string, mixed> */
    private static function paidOrder(): array
    {
        return [
            'id' => 1001,
            'status' => 'processing',
            'total' => '150.00',
            'discount_total' => '10.00',
            'date_created_gmt' => '2026-12-01T13:30:00',
            'customer_note' => 'Produto enviado por SEDEX',
            'billing' => [
                'first_name' => 'Maria',
                'last_name' => 'Silva',
                'email' => 'Maria@Example.com',
            ],
            'meta_data' => [
                ['id' => 7, 'key' => '_billing_cpf', 'value' => '529.982.247-25'],
            ],
            'line_items' => [
                ['name' => 'Camiseta', 'quantity' => 2, 'subtotal' => '160.00'],
            ],
        ];
    }
}
