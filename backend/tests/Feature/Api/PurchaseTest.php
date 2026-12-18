<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Datas de filtro são interpretadas no fuso da aplicação.
        date_default_timezone_set('America/Sao_Paulo');
    }

    public function test_registra_compra_com_valores_decimais_e_itens(): void
    {
        $response = $this->withToken($this->tokenWith(['purchases:write']))
            ->postJson('/api/v1/purchases', $this->payload())
            ->assertCreated()
            ->assertJsonPath('meta.status', 'created')
            ->assertJsonPath('data.reference_code', 'ABC-1')
            ->assertJsonPath('data.amount', 150)
            ->assertJsonPath('data.discount', 10)
            ->assertJsonPath('data.notes', 'Produto enviado por SEDEX')
            ->assertJsonPath('data.customer.name', 'Maria')
            ->assertJsonPath('data.customer.email', 'maria@example.com')
            ->assertJsonPath('data.customer.cpf', '52998224725')
            ->assertJsonPath('data.products.0.name', 'Camiseta')
            ->assertJsonPath('data.products.0.quantity', 2)
            ->assertJsonPath('data.products.0.unit_price', 80)
            ->assertJsonPath('data.products.0.total', 160);

        $this->assertTrue(
            Carbon::parse($response->json('data.purchased_at'))
                ->equalTo(Carbon::parse('2026-12-01T10:30:00-03:00')),
        );
    }

    public function test_envio_repetido_devolve_compra_original_sem_alterar_cliente_nem_produtos(): void
    {
        $token = $this->tokenWith(['purchases:write']);

        $this->withToken($token)
            ->postJson('/api/v1/purchases', $this->payload())
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/v1/purchases', $this->payload([
                'amount' => 999.00,
                'customer' => ['name' => 'Outro Nome', 'email' => 'outro@example.com', 'cpf' => '529.982.247-25'],
                'products' => [['name' => 'Boné', 'quantity' => 1, 'unit_price' => 30.00]],
            ]))
            ->assertOk()
            ->assertJsonPath('meta.status', 'ignored')
            ->assertJsonPath('data.amount', 150)
            ->assertJsonPath('data.customer.name', 'Maria');

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('customers', ['name' => 'Maria']);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseMissing('products', ['name' => 'Boné']);
    }

    public function test_cpf_invalido_retorna_422(): void
    {
        $response = $this->withToken($this->tokenWith(['purchases:write']))
            ->postJson('/api/v1/purchases', $this->payload([
                'customer' => ['name' => 'Maria', 'email' => 'maria@example.com', 'cpf' => '529.982.247-26'],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer.cpf']);

        $this->assertSame(
            'O campo CPF do cliente deve ser um CPF válido.',
            $response->json('errors')['customer.cpf'][0],
        );
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_compra_sem_produtos_retorna_422(): void
    {
        $this->withToken($this->tokenWith(['purchases:write']))
            ->postJson('/api/v1/purchases', $this->payload(['products' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['products']);
    }

    public function test_quantidade_zero_retorna_422(): void
    {
        $this->withToken($this->tokenWith(['purchases:write']))
            ->postJson('/api/v1/purchases', $this->payload([
                'products' => [['name' => 'Camiseta', 'quantity' => 0, 'unit_price' => 80.00]],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['products.0.quantity']);
    }

    public function test_compra_registrada_pela_api_gera_info_com_codigo_e_resultado(): void
    {
        Log::spy();
        $token = $this->tokenWith(['purchases:write']);

        $this->withToken($token)->postJson('/api/v1/purchases', $this->payload())->assertCreated();
        $this->withToken($token)->postJson('/api/v1/purchases', $this->payload())->assertOk();

        Log::shouldHaveReceived('info')
            ->with('Compra registrada pela API.', ['codigo' => 'ABC-1', 'resultado' => 'criada'])
            ->once();
        Log::shouldHaveReceived('info')
            ->with('Compra registrada pela API.', ['codigo' => 'ABC-1', 'resultado' => 'repetida'])
            ->once();
    }

    public function test_token_de_login_nao_pode_registrar_compra(): void
    {
        $this->withToken($this->tokenWith(['purchases:read']))
            ->postJson('/api/v1/purchases', $this->payload())
            ->assertForbidden();
    }

    public function test_sem_token_nao_registra_compra(): void
    {
        $this->postJson('/api/v1/purchases', $this->payload())->assertUnauthorized();
    }

    public function test_listagem_pagina_do_mais_recente_para_o_mais_antigo(): void
    {
        $this->seedPurchases();

        $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson('/api/v1/purchases?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.reference_code', 'DEF-3')
            ->assertJsonPath('data.1.reference_code', 'XYZ-2')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson('/api/v1/purchases?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'ABC-1');
    }

    public function test_listagem_usa_padrao_de_15_por_pagina(): void
    {
        $this->seedPurchases();

        $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson('/api/v1/purchases')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1);
    }

    public function test_filtra_por_codigo_de_referencia_sem_diferenciar_caixa(): void
    {
        $this->seedPurchases();

        $this->listWith(['reference_code' => 'def'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'DEF-3');
    }

    public function test_filtra_por_nome_e_email_parciais(): void
    {
        $this->seedPurchases();

        $this->listWith(['customer_name' => 'mari'])->assertJsonCount(2, 'data');
        $this->listWith(['customer_email' => 'joao@'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'XYZ-2');
    }

    public function test_filtra_cpf_com_ou_sem_mascara_e_parcial(): void
    {
        $this->seedPurchases();

        $this->listWith(['customer_cpf' => '529.982'])->assertJsonCount(2, 'data');
        $this->listWith(['customer_cpf' => '52998224725'])->assertJsonCount(2, 'data');
        $this->listWith(['customer_cpf' => '111.444.777-35'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'XYZ-2');
    }

    public function test_filtro_de_data_final_inclui_o_dia_inteiro(): void
    {
        $this->seedPurchases();

        // XYZ-2 foi comprada às 23:30 do dia 10 e deve entrar no filtro que termina nesse dia.
        $this->listWith(['date_from' => '2026-12-02', 'date_to' => '2026-12-10'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'XYZ-2');
    }

    public function test_filtro_de_valor_minimo_e_maximo_inclusivo(): void
    {
        $this->seedPurchases();

        $this->listWith(['amount_min' => 150, 'amount_max' => 150])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'ABC-1');

        $this->listWith(['amount_min' => 140, 'amount_max' => 200])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'ABC-1');
    }

    public function test_caracteres_curinga_do_usuario_sao_tratados_como_texto(): void
    {
        $this->seedPurchases();

        $this->listWith(['reference_code' => '%'])->assertJsonCount(0, 'data');
        $this->listWith(['customer_name' => '_'])->assertJsonCount(0, 'data');
    }

    public function test_filtros_invalidos_retornam_422(): void
    {
        $token = $this->tokenWith(['purchases:read']);

        $this->withToken($token)
            ->getJson('/api/v1/purchases?date_from=10/12/2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_from']);

        $this->withToken($token)
            ->getJson('/api/v1/purchases?amount_min=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount_min']);

        $this->withToken($token)
            ->getJson('/api/v1/purchases?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_periodo_com_data_final_anterior_a_inicial_retorna_422(): void
    {
        $response = $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson('/api/v1/purchases?date_from=2026-12-10&date_to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);

        $this->assertSame(
            'A data final deve ser igual ou posterior à data inicial.',
            $response->json('errors')['date_to'][0],
        );
    }

    public function test_periodo_com_mesmo_dia_apenas_uma_data_e_datas_futuras_sao_validos(): void
    {
        $this->seedPurchases();

        // Mesmo dia: entra somente XYZ-2 (10/12 às 23:30).
        $this->listWith(['date_from' => '2026-12-10', 'date_to' => '2026-12-10'])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'XYZ-2');

        $this->listWith(['date_from' => '2026-12-10'])->assertJsonCount(2, 'data');
        $this->listWith(['date_to' => '2026-12-10'])->assertJsonCount(2, 'data');

        $this->listWith(['date_from' => '2027-01-01', 'date_to' => '2027-12-31'])->assertJsonCount(0, 'data');
    }

    public function test_data_com_formato_invalido_mantem_apenas_o_erro_de_formato(): void
    {
        $token = $this->tokenWith(['purchases:read']);

        $this->withToken($token)
            ->getJson('/api/v1/purchases?date_from=10/12/2026&date_to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_from'])
            ->assertJsonMissingValidationErrors(['date_to']);

        $this->withToken($token)
            ->getJson('/api/v1/purchases?date_from=2026-12-10&date_to=01/12/2026')
            ->assertUnprocessable()
            ->assertJsonCount(1, 'errors.date_to')
            ->assertJsonValidationErrors(['date_to']);
    }

    /** @param array<string, mixed> $query */
    private function listWith(array $query): TestResponse
    {
        return $this->withToken($this->tokenWith(['purchases:read']))
            ->getJson('/api/v1/purchases?'.http_build_query($query))
            ->assertOk();
    }

    /** Cria três compras pela API: ABC-1 (01/12), XYZ-2 (10/12 23:30) e DEF-3 (15/12). */
    private function seedPurchases(): void
    {
        $token = $this->tokenWith(['purchases:write']);

        $purchases = [
            $this->payload(),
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

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        $payload = array_replace_recursive([
            'reference_code' => 'ABC-1',
            'amount' => 150.00,
            'discount' => 10.00,
            'purchased_at' => '2026-12-01T10:30:00-03:00',
            'notes' => 'Produto enviado por SEDEX',
            'customer' => ['name' => 'Maria', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'],
            'products' => [['name' => 'Camiseta', 'quantity' => 2, 'unit_price' => 80.00]],
        ], $overrides);

        // A lista de produtos informada substitui a padrão, em vez de ser mesclada a ela.
        if (array_key_exists('products', $overrides)) {
            $payload['products'] = $overrides['products'];
        }

        return $payload;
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
