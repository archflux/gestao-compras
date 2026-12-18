<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WooCommerceReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private const API_URL = 'https://loja.example.test';

    private const CONSUMER_KEY = 'ck_teste';

    private const CONSUMER_SECRET = 'cs_segredo_de_teste';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.woocommerce.api_url' => self::API_URL,
            'services.woocommerce.consumer_key' => self::CONSUMER_KEY,
            'services.woocommerce.consumer_secret' => self::CONSUMER_SECRET,
            'services.woocommerce.reconcile_window_minutes' => 1440,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_registra_pedido_que_o_webhook_nao_recebeu(): void
    {
        $this->fakeStore([[$this->paidOrder()]]);

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('Compras criadas: 1')
            ->assertSuccessful();

        $this->assertDatabaseHas('purchases', [
            'reference_code' => 'WC-1001',
            'amount_cents' => 15000,
            'discount_cents' => 1000,
            'notes' => 'Produto enviado por SEDEX',
        ]);
        $this->assertDatabaseHas('customers', [
            'email' => 'maria@example.com',
            'cpf' => '52998224725',
        ]);
    }

    public function test_executar_duas_vezes_nao_duplica_compras(): void
    {
        $this->fakeStore([[$this->paidOrder()]]);

        $this->artisan('woocommerce:reconcile')->assertSuccessful();

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('Já registrados: 1')
            ->assertSuccessful();

        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_ignora_pedidos_fora_de_processing_e_completed(): void
    {
        $order = $this->paidOrder();
        $order['status'] = 'pending';
        $this->fakeStore([[$order]]);

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('Ignorados por status: 1')
            ->assertSuccessful();

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_pedido_incompleto_conta_como_falha_e_os_demais_sao_registrados(): void
    {
        $incomplete = $this->paidOrder();
        $incomplete['id'] = 1002;
        $incomplete['meta_data'] = [];
        $this->fakeStore([[$incomplete, $this->paidOrder()]]);

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('Com falha (dados incompletos): 1')
            ->assertSuccessful();

        $this->assertDatabaseHas('purchases', ['reference_code' => 'WC-1001']);
        $this->assertDatabaseMissing('purchases', ['reference_code' => 'WC-1002']);
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_percorre_todas_as_paginas_da_resposta_da_loja(): void
    {
        $secondOrder = $this->paidOrder();
        $secondOrder['id'] = 1002;
        $secondOrder['meta_data'] = [['id' => 8, 'key' => '_billing_cpf', 'value' => '11144477735']];
        $this->fakeStore([[$this->paidOrder()], [$secondOrder]]);

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('Pedidos encontrados: 2')
            ->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertDatabaseHas('purchases', ['reference_code' => 'WC-1001']);
        $this->assertDatabaseHas('purchases', ['reference_code' => 'WC-1002']);
    }

    public function test_erro_da_loja_falha_o_comando_sem_criar_compras(): void
    {
        Http::fake(['*' => Http::response(['message' => 'erro interno'], 500)]);

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('HTTP 500')
            ->assertFailed();

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_saida_de_erro_nunca_mostra_o_consumer_secret(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->artisan('woocommerce:reconcile')
            ->doesntExpectOutputToContain(self::CONSUMER_SECRET)
            ->assertFailed();
    }

    public function test_sem_configuracao_o_comando_nao_faz_requisicao(): void
    {
        config(['services.woocommerce.api_url' => null]);
        Http::fake();

        $this->artisan('woocommerce:reconcile')
            ->expectsOutputToContain('não configurada')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_janela_vem_da_configuracao_por_padrao(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00', 'UTC'));
        config(['services.woocommerce.reconcile_window_minutes' => 60]);
        $this->fakeStore([[]]);

        $this->artisan('woocommerce:reconcile')->assertSuccessful();

        $this->assertModifiedAfter('2026-12-18T11:00:00');
    }

    public function test_opcao_minutes_substitui_a_janela_configurada(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00', 'UTC'));
        $this->fakeStore([[]]);

        $this->artisan('woocommerce:reconcile', ['--minutes' => 30])->assertSuccessful();

        $this->assertModifiedAfter('2026-12-18T11:30:00');
    }

    /**
     * Responde as páginas informadas; X-WP-TotalPages indica quantas existem, como a loja faz.
     *
     * @param  list<list<array<string, mixed>>>  $pages
     */
    private function fakeStore(array $pages): void
    {
        Http::fake(function (Request $request) use ($pages) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $page = (int) ($query['page'] ?? 1);

            return Http::response(
                $pages[$page - 1] ?? [],
                200,
                ['X-WP-TotalPages' => (string) count($pages)],
            );
        });
    }

    private function assertModifiedAfter(string $expected): void
    {
        Http::assertSent(function (Request $request) use ($expected): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['modified_after'] ?? null) === $expected;
        });
    }

    /** @return array<string, mixed> */
    private function paidOrder(): array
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
                'email' => 'maria@example.com',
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
