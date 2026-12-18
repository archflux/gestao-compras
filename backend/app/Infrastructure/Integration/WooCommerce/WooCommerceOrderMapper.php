<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce;

use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Customer\ValueObjects\Email;
use App\Domain\Purchase\Data\NewPurchase;
use App\Domain\Shared\ValueObjects\Money;
use App\Infrastructure\Integration\WooCommerce\Exceptions\IncompleteWooCommerceOrderException;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

/**
 * Adapter: converte o payload de pedido do WooCommerce (REST v3) em NewPurchase do domínio.
 */
final class WooCommerceOrderMapper
{
    /** Só pedidos nestes status viram compra; os demais são ignorados. */
    public const REGISTERED_STATUSES = ['processing', 'completed'];

    /** Chaves de meta_data em que o checkout de teste grava o CPF; a primeira preenchida vence. */
    private const CPF_META_KEYS = ['_billing_cpf', 'billing_cpf'];

    /**
     * @param  array<string, mixed>  $order
     *
     * @throws IncompleteWooCommerceOrderException quando falta dado obrigatório ou ele é inválido
     */
    public function toNewPurchase(array $order): NewPurchase
    {
        $billing = $this->requiredArray($order, 'billing', 'dados de cobrança');
        $firstName = $this->requiredText($billing, 'first_name', 'nome do cliente');
        $lastName = $this->optionalText($billing, 'last_name');

        return new NewPurchase(
            referenceCode: 'WC-'.$this->requiredId($order),
            amount: $this->formatCents($this->cents($order, 'total', 'total do pedido')),
            discount: $this->formatCents($this->cents($order, 'discount_total', 'desconto do pedido')),
            purchasedAt: $this->purchasedAt($order),
            customer: [
                'name' => trim($firstName.' '.($lastName ?? '')),
                'email' => $this->email($billing),
                'cpf' => $this->cpf($order),
            ],
            products: $this->products($order),
            notes: $this->optionalText($order, 'customer_note'),
        );
    }

    private function requiredId(array $order): int
    {
        $id = $order['id'] ?? null;

        if (! is_int($id) || $id < 1) {
            throw IncompleteWooCommerceOrderException::missing('código do pedido');
        }

        return $id;
    }

    private function purchasedAt(array $order): DateTimeImmutable
    {
        $raw = $this->requiredText($order, 'date_created_gmt', 'data do pedido');

        try {
            return new DateTimeImmutable($raw, new DateTimeZone('UTC'));
        } catch (Exception) {
            throw IncompleteWooCommerceOrderException::invalid('data do pedido');
        }
    }

    private function email(array $billing): string
    {
        $raw = $this->requiredText($billing, 'email', 'e-mail do cliente');

        try {
            return Email::fromString($raw)->value;
        } catch (InvalidArgumentException) {
            throw IncompleteWooCommerceOrderException::invalid('e-mail do cliente');
        }
    }

    private function cpf(array $order): string
    {
        $cpf = $this->cpfFromMeta($order);

        if ($cpf === null) {
            throw IncompleteWooCommerceOrderException::missing('CPF do cliente');
        }

        if (! Cpf::isValid($cpf)) {
            throw IncompleteWooCommerceOrderException::invalid('CPF do cliente');
        }

        return Cpf::onlyDigits($cpf);
    }

    private function cpfFromMeta(array $order): ?string
    {
        $metaData = $order['meta_data'] ?? [];

        if (! is_array($metaData)) {
            return null;
        }

        $values = [];
        foreach ($metaData as $meta) {
            if (! is_array($meta) || ! is_string($meta['key'] ?? null) || ! is_string($meta['value'] ?? null)) {
                continue;
            }
            $values[$meta['key']] = trim($meta['value']);
        }

        foreach (self::CPF_META_KEYS as $key) {
            if (isset($values[$key]) && $values[$key] !== '') {
                return $values[$key];
            }
        }

        return null;
    }

    /** @return list<array{name: string, quantity: int, unit_price: string}> */
    private function products(array $order): array
    {
        $lineItems = $order['line_items'] ?? null;

        if (! is_array($lineItems) || $lineItems === []) {
            throw IncompleteWooCommerceOrderException::missing('produtos do pedido');
        }

        $products = [];
        foreach ($lineItems as $item) {
            if (! is_array($item)) {
                throw IncompleteWooCommerceOrderException::missing('produtos do pedido');
            }

            $quantity = $this->quantity($item);
            $subtotalCents = $this->cents($item, 'subtotal', 'subtotal do produto');

            // subtotal é o total da linha (quantidade x preço) antes do desconto; o unitário é arredondado para o centavo.
            $products[] = [
                'name' => $this->requiredText($item, 'name', 'nome do produto'),
                'quantity' => $quantity,
                'unit_price' => $this->formatCents((int) round($subtotalCents / $quantity)),
            ];
        }

        return $products;
    }

    private function quantity(array $item): int
    {
        $quantity = $item['quantity'] ?? null;

        if ($quantity === null) {
            throw IncompleteWooCommerceOrderException::missing('quantidade do produto');
        }

        if (! is_int($quantity) || $quantity < 1) {
            throw IncompleteWooCommerceOrderException::invalid('quantidade do produto');
        }

        return $quantity;
    }

    private function cents(array $data, string $key, string $label): int
    {
        $value = $data[$key] ?? null;

        if ($value === null || $value === '') {
            throw IncompleteWooCommerceOrderException::missing($label);
        }

        if (! is_numeric($value)) {
            throw IncompleteWooCommerceOrderException::invalid($label);
        }

        try {
            return Money::fromDecimal($value)->cents;
        } catch (InvalidArgumentException) {
            throw IncompleteWooCommerceOrderException::invalid($label);
        }
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** @return array<string, mixed> */
    private function requiredArray(array $data, string $key, string $label): array
    {
        $value = $data[$key] ?? null;

        if (! is_array($value)) {
            throw IncompleteWooCommerceOrderException::missing($label);
        }

        return $value;
    }

    private function requiredText(array $data, string $key, string $label): string
    {
        $text = $this->optionalText($data, $key);

        if ($text === null) {
            throw IncompleteWooCommerceOrderException::missing($label);
        }

        return $text;
    }

    private function optionalText(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $text = trim($value);

        return $text === '' ? null : $text;
    }
}
