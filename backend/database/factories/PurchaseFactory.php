<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Compra fictícia no formato do envio de compras (NewPurchase). Usar com raw(); não grava no banco.
 *
 * amount é sempre a soma dos itens menos o desconto, como um envio real calcularia.
 */
final class PurchaseFactory extends Factory
{
    /** Produtos da loja de demonstração (woocommerce/setup-store.php). Preços em reais. */
    public const PRODUTOS = [
        ['name' => 'Camiseta', 'unit_price' => '79.90'],
        ['name' => 'Caneca', 'unit_price' => '39.90'],
        ['name' => 'Adesivo', 'unit_price' => '9.90'],
    ];

    private const OBSERVACOES = [
        'Produto enviado por SEDEX',
        'Retirar na loja',
        'Entregar após as 18h',
        'Cliente pediu embalagem para presente',
        'Pagamento na entrega',
        'Troca combinada por WhatsApp',
        'Cobrar frete à parte',
        'Cliente recorrente',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reference_code' => 'DEMO-0000',
            'customer' => CustomerFactory::new()->raw(),
            'products' => fn (): array => $this->linhas(),
            'discount' => fn (array $atributos): string => $this->descontoAleatorio(
                self::totalEmCentavos($atributos['products']),
            ),
            'amount' => fn (array $atributos): string => self::reais(
                self::totalEmCentavos($atributos['products']) - self::centavos($atributos['discount']),
            ),
            'purchased_at' => fn (): string => now()->subMinutes(fake()->numberBetween(0, 60 * 24 * 60))->toIso8601String(),
            'notes' => fn (): ?string => fake()->boolean(75) ? fake()->randomElement(self::OBSERVACOES) : null,
        ];
    }

    /** @return list<array{name: string, quantity: int, unit_price: string}> */
    private function linhas(): array
    {
        $produtos = fake()->randomElements(self::PRODUTOS, fake()->numberBetween(1, 3));

        return array_map(
            static fn (array $produto): array => [
                'name' => $produto['name'],
                'quantity' => fake()->numberBetween(1, 3),
                'unit_price' => $produto['unit_price'],
            ],
            $produtos,
        );
    }

    /** Cerca de 40% das compras têm desconto entre 5% e 20% do total dos itens. */
    private function descontoAleatorio(int $totalEmCentavos): string
    {
        if (! fake()->boolean(40)) {
            return '0.00';
        }

        return self::reais(intdiv($totalEmCentavos * fake()->numberBetween(5, 20), 100));
    }

    /** @param list<array{name: string, quantity: int, unit_price: string}> $linhas */
    private static function totalEmCentavos(array $linhas): int
    {
        $total = 0;
        foreach ($linhas as $linha) {
            $total += self::centavos($linha['unit_price']) * $linha['quantity'];
        }

        return $total;
    }

    private static function centavos(string $valor): int
    {
        return (int) round((float) $valor * 100);
    }

    private static function reais(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }
}
