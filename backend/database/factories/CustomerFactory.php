<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** Cliente fictício no formato do envio de compras (name, email, cpf). Usar com raw(); não grava no banco. */
final class CustomerFactory extends Factory
{
    /** @return array{name: string, email: string, cpf: string} */
    public function definition(): array
    {
        $nome = fake('pt_BR')->firstName().' '.fake('pt_BR')->lastName();

        return [
            'name' => $nome,
            'email' => Str::slug(Str::ascii($nome), '.').'@example.com',
            'cpf' => self::gerarCpf(),
        ];
    }

    /** Cliente fixo do pedido de demonstração da loja (woocommerce/create-demo-order.php). */
    public function maria(): static
    {
        return $this->state([
            'name' => 'Maria Demonstração',
            'email' => 'maria@example.com',
            'cpf' => '52998224725',
        ]);
    }

    /** Gera um CPF com dígitos verificadores válidos. */
    public static function gerarCpf(): string
    {
        do {
            $digitos = [];
            for ($i = 0; $i < 9; $i++) {
                $digitos[] = random_int(0, 9);
            }
        } while (count(array_unique($digitos)) === 1);

        foreach ([9, 10] as $tamanho) {
            $soma = 0;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += $digitos[$i] * ($tamanho + 1 - $i);
            }
            $digitos[] = ($soma * 10) % 11 % 10;
        }

        return implode('', $digitos);
    }
}
