<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        date_default_timezone_set('America/Sao_Paulo');
    }

    public function test_resumo_sem_compras_devolve_zeros(): void
    {
        $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertExactJson(['data' => [
                'purchase_count' => 0,
                'total_amount' => 0.0,
                'average_amount' => 0.0,
                'total_discount' => 0.0,
                'average_discount' => 0.0,
                'total_products_quantity' => 0,
                'total_products_value' => 0.0,
                'average_product_value' => 0.0,
            ]]);
    }

    public function test_resumo_agrega_compras_e_produtos(): void
    {
        $this->seedPurchases();

        // Médias: 1180 / 3 = 393.33; produtos 1190 / 9 unidades = 132.22.
        $this->summaryWith([])
            ->assertJsonPath('data.purchase_count', 3)
            ->assertJsonPath('data.total_amount', 1180)
            ->assertJsonPath('data.average_amount', 393.33)
            ->assertJsonPath('data.total_discount', 15)
            ->assertJsonPath('data.average_discount', 5)
            ->assertJsonPath('data.total_products_quantity', 9)
            ->assertJsonPath('data.total_products_value', 1190)
            ->assertJsonPath('data.average_product_value', 132.22);
    }

    public function test_resumo_respeita_filtro_de_periodo_com_data_final_inclusiva(): void
    {
        $this->seedPurchases();

        // Entram XYZ-2 (10/12 às 23:30) e DEF-3 (15/12).
        $this->summaryWith(['date_from' => '2026-12-10', 'date_to' => '2026-12-15'])
            ->assertJsonPath('data.purchase_count', 2)
            ->assertJsonPath('data.total_amount', 1030)
            ->assertJsonPath('data.average_amount', 515)
            ->assertJsonPath('data.total_products_quantity', 7)
            ->assertJsonPath('data.total_products_value', 1030)
            ->assertJsonPath('data.average_product_value', 147.14);
    }

    public function test_compras_por_cliente_ordenadas_por_total(): void
    {
        $this->seedPurchases();

        $this->listWith('/api/v1/dashboard/customers')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.customer.name', 'João')
            ->assertJsonPath('data.0.customer.cpf', '11144477735')
            ->assertJsonPath('data.0.purchase_count', 1)
            ->assertJsonPath('data.0.total_amount', 900)
            ->assertJsonPath('data.0.average_amount', 900)
            ->assertJsonPath('data.1.customer.name', 'Maria')
            ->assertJsonPath('data.1.purchase_count', 2)
            ->assertJsonPath('data.1.total_amount', 280)
            ->assertJsonPath('data.1.average_amount', 140)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_compras_por_produto_dividem_total_pelo_numero_de_compras(): void
    {
        $this->seedPurchases();

        // Camiseta aparece em ABC-1 e DEF-3: total 240 / 2 compras = 120.
        $this->listWith('/api/v1/dashboard/products')
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.product.name', 'Tênis')
            ->assertJsonPath('data.0.total_amount', 900)
            ->assertJsonPath('data.1.product.name', 'Camiseta')
            ->assertJsonPath('data.1.quantity', 3)
            ->assertJsonPath('data.1.purchase_count', 2)
            ->assertJsonPath('data.1.total_amount', 240)
            ->assertJsonPath('data.1.average_amount', 120)
            ->assertJsonPath('data.2.product.name', 'Meia')
            ->assertJsonPath('data.2.quantity', 5)
            ->assertJsonPath('data.2.average_amount', 50);
    }

    public function test_filtro_de_cpf_vale_para_os_endpoints_do_dashboard(): void
    {
        $this->seedPurchases();

        $this->listWith('/api/v1/dashboard/customers?customer_cpf=529.982.247-25')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.name', 'Maria');

        $this->listWith('/api/v1/dashboard/products?customer_cpf=52998224725')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.product.name', 'Camiseta')
            ->assertJsonPath('data.0.total_amount', 240)
            ->assertJsonPath('data.1.product.name', 'Meia');
    }

    public function test_listagens_paginam_com_meta(): void
    {
        $this->seedPurchases();

        $this->listWith('/api/v1/dashboard/products?per_page=2&page=2')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product.name', 'Meia')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_periodo_com_data_final_anterior_a_inicial_retorna_422_em_todos_os_endpoints(): void
    {
        $token = $this->tokenWith(['purchases:read']);

        foreach (['summary', 'customers', 'products'] as $endpoint) {
            $response = $this->withToken($token)
                ->getJson("/api/v1/dashboard/{$endpoint}?date_from=2026-12-15&date_to=2026-12-01")
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['date_to']);

            $this->assertSame(
                'A data final deve ser igual ou posterior à data inicial.',
                $response->json('errors')['date_to'][0],
                "Endpoint {$endpoint} devia recusar período invertido.",
            );
        }
    }

    public function test_periodo_com_mesmo_dia_apenas_uma_data_e_datas_futuras_sao_validos(): void
    {
        $this->seedPurchases();

        // Mesmo dia: entra somente XYZ-2 (João, 10/12 às 23:30).
        $this->summaryWith(['date_from' => '2026-12-10', 'date_to' => '2026-12-10'])
            ->assertJsonPath('data.purchase_count', 1)
            ->assertJsonPath('data.total_amount', 900);

        $this->summaryWith(['date_from' => '2026-12-10'])->assertJsonPath('data.purchase_count', 2);
        $this->summaryWith(['date_to' => '2026-12-10'])->assertJsonPath('data.purchase_count', 2);
        $this->summaryWith(['date_from' => '2027-01-01', 'date_to' => '2027-12-31'])
            ->assertJsonPath('data.purchase_count', 0);

        $this->listWith('/api/v1/dashboard/customers?date_from=2026-12-10&date_to=2026-12-10')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer.name', 'João');

        $this->listWith('/api/v1/dashboard/products?date_to=2026-12-10')
            ->assertJsonCount(2, 'data');
    }

    public function test_dashboard_exige_ability_de_leitura(): void
    {
        $this->withToken($this->tokenWith(['purchases:write']))
            ->getJson('/api/v1/dashboard/summary')
            ->assertForbidden();
    }

    public function test_dashboard_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/dashboard/customers')->assertUnauthorized();
    }

    /** @param array<string, string> $query */
    private function summaryWith(array $query): TestResponse
    {
        return $this->listWith('/api/v1/dashboard/summary?'.http_build_query($query));
    }

    private function listWith(string $uri): TestResponse
    {
        return $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson($uri)
            ->assertOk();
    }

    /** Cria três compras pela API: ABC-1 (Maria, 01/12), XYZ-2 (João, 10/12 23:30) e DEF-3 (Maria, 15/12). */
    private function seedPurchases(): void
    {
        $token = $this->tokenWith(['purchases:write']);

        $purchases = [
            [
                'reference_code' => 'ABC-1',
                'amount' => 150.00,
                'discount' => 10.00,
                'purchased_at' => '2026-12-01T10:30:00-03:00',
                'notes' => null,
                'customer' => ['name' => 'Maria', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'],
                'products' => [['name' => 'Camiseta', 'quantity' => 2, 'unit_price' => 80.00]],
            ],
            [
                'reference_code' => 'XYZ-2',
                'amount' => 900.00,
                'discount' => 0.00,
                'purchased_at' => '2026-12-10T23:30:00-03:00',
                'notes' => null,
                'customer' => ['name' => 'João', 'email' => 'joao@example.com', 'cpf' => '111.444.777-35'],
                'products' => [['name' => 'Tênis', 'quantity' => 1, 'unit_price' => 900.00]],
            ],
            [
                'reference_code' => 'DEF-3',
                'amount' => 130.00,
                'discount' => 5.00,
                'purchased_at' => '2026-12-15T08:00:00-03:00',
                'notes' => null,
                'customer' => ['name' => 'Maria', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'],
                'products' => [
                    ['name' => 'Camiseta', 'quantity' => 1, 'unit_price' => 80.00],
                    ['name' => 'Meia', 'quantity' => 5, 'unit_price' => 10.00],
                ],
            ],
        ];

        foreach ($purchases as $purchase) {
            $this->withToken($token)->postJson('/api/v1/purchases', $purchase)->assertCreated();
        }
    }

    /** @param list<string> $abilities */
    private function tokenWith(array $abilities): string
    {
        // O guard do Sanctum guarda o usuário da primeira requisição; cada token novo precisa de guard limpo.
        $this->app['auth']->forgetGuards();

        $user = User::query()->firstOrCreate(
            ['email' => 'operador@example.com'],
            ['name' => 'Operador', 'password' => 'senha-teste-123'],
        );

        return $user->createToken('teste', $abilities)->plainTextToken;
    }
}
