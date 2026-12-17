<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Infrastructure\Persistence\Models\CustomerModel;
use App\Infrastructure\Persistence\Models\PurchaseModel;
use Database\Seeders\DemoPurchasesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DemoPurchasesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_semeia_banco_vazio_em_ambiente_local(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DemoPurchasesSeeder::class);

        $this->assertSame(30, PurchaseModel::query()->count());
        $this->assertSame(6, CustomerModel::query()->count());
        $this->assertTrue(CustomerModel::query()->where('cpf', '52998224725')->where('email', 'maria@example.com')->exists());
        $this->assertSame(0, PurchaseModel::query()->where('reference_code', 'not like', 'DEMO-%')->count());
    }

    public function test_rodar_de_novo_nao_duplica_compras(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DemoPurchasesSeeder::class);
        $this->seed(DemoPurchasesSeeder::class);

        $this->assertSame(30, PurchaseModel::query()->count());
    }

    public function test_fora_de_local_nao_semeia(): void
    {
        $this->app['env'] = 'production';

        $this->seed(DemoPurchasesSeeder::class);

        $this->assertSame(0, PurchaseModel::query()->count());
    }
}
