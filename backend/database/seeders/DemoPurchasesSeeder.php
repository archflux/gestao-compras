<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Purchase\Data\NewPurchase;
use App\Domain\Purchase\Services\PurchaseServiceInterface;
use App\Infrastructure\Persistence\Models\PurchaseModel;
use Database\Factories\CustomerFactory;
use Database\Factories\PurchaseFactory;
use DateTimeImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoPurchasesSeeder extends Seeder
{
    private const QUANTIDADE_DE_COMPRAS = 30;

    private const QUANTIDADE_DE_CLIENTES_ALEATORIOS = 5;

    /**
     * Cria compras fictícias pelo serviço de compras, para o banco já ter dados ao subir.
     * Só roda em APP_ENV=local, com SEED_DEMO_DATA ligado e sem nenhuma compra no banco.
     */
    public function run(): void
    {
        if (! config('seeding.demo_data') || ! app()->environment('local')) {
            return;
        }

        if (PurchaseModel::query()->exists()) {
            return;
        }

        $clientes = [CustomerFactory::new()->maria()->raw()];
        for ($i = 0; $i < self::QUANTIDADE_DE_CLIENTES_ALEATORIOS; $i++) {
            $clientes[] = CustomerFactory::new()->raw();
        }

        $servico = app(PurchaseServiceInterface::class);

        DB::transaction(function () use ($servico, $clientes): void {
            for ($numero = 1; $numero <= self::QUANTIDADE_DE_COMPRAS; $numero++) {
                $estado = ['reference_code' => sprintf('DEMO-%04d', $numero)];

                if ($numero === 1) {
                    // Mesmo pedido da loja (woocommerce/create-demo-order.php): Maria, 2 camisetas, com observação.
                    $estado += [
                        'customer' => $clientes[0],
                        'products' => [['name' => 'Camiseta', 'quantity' => 2, 'unit_price' => '79.90']],
                        'discount' => '0.00',
                        'notes' => 'Produto enviado por SEDEX',
                    ];
                } else {
                    // Em rodízio, para todos os clientes terem compras.
                    $estado['customer'] = $clientes[$numero % count($clientes)];
                }

                $atributos = PurchaseFactory::new()->state($estado)->raw();

                $servico->register(new NewPurchase(
                    referenceCode: $atributos['reference_code'],
                    amount: $atributos['amount'],
                    discount: $atributos['discount'],
                    purchasedAt: new DateTimeImmutable($atributos['purchased_at']),
                    customer: $atributos['customer'],
                    products: $atributos['products'],
                    notes: $atributos['notes'],
                ));
            }
        });
    }
}
