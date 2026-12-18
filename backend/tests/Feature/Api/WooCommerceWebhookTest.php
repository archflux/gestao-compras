<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class WooCommerceWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/integrations/woocommerce/orders';

    private const SECRET = 'segredo-de-teste';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.woocommerce.webhook_secret' => self::SECRET]);
    }

    public function test_rejects_request_without_signature(): void
    {
        $this->postRaw($this->encode($this->paidOrder()))
            ->assertStatus(401);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_rejects_signature_computed_with_another_secret(): void
    {
        $body = $this->encode($this->paidOrder());

        $this->postRaw($body, $this->sign($body, 'outro-segredo'))
            ->assertStatus(401);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_rejects_when_secret_is_not_configured(): void
    {
        config(['services.woocommerce.webhook_secret' => null]);
        $body = $this->encode($this->paidOrder());

        $this->postRaw($body, $this->sign($body, ''))
            ->assertStatus(401);
    }

    public function test_answers_webhook_creation_ping_with_200(): void
    {
        $body = 'webhook_id=12';

        $this->postRaw($body, $this->sign($body), 'application/x-www-form-urlencoded')
            ->assertStatus(200)
            ->assertJson(['meta' => ['status' => 'ping']]);
    }

    public function test_skips_orders_that_are_not_paid(): void
    {
        $order = $this->paidOrder();
        $order['status'] = 'pending';

        $this->signedPost($order)
            ->assertStatus(200)
            ->assertExactJson(['meta' => ['status' => 'skipped']]);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_registers_processing_order(): void
    {
        $this->signedPost($this->paidOrder())
            ->assertStatus(201)
            ->assertJsonPath('meta.status', 'created')
            ->assertJsonPath('data.reference_code', 'WC-1001');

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
        $this->assertDatabaseHas('purchase_items', [
            'quantity' => 2,
            'unit_price_cents' => 8000,
        ]);
    }

    public function test_ignores_repeated_order_without_duplicating_it(): void
    {
        $this->signedPost($this->paidOrder())->assertStatus(201);

        $this->signedPost($this->paidOrder())
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'ignored');

        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_rejects_paid_order_without_cpf_with_422(): void
    {
        $order = $this->paidOrder();
        $order['meta_data'] = [];

        $this->signedPost($order)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pedido do WooCommerce sem o campo obrigatório: CPF do cliente.');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_rejects_body_that_is_not_json(): void
    {
        $body = '{"id": 1001,';

        $this->postRaw($body, $this->sign($body))
            ->assertStatus(422);

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_assinatura_invalida_gera_aviso_com_ip_e_sem_o_corpo(): void
    {
        Log::spy();
        $body = $this->encode($this->paidOrder());

        $this->postRaw($body, $this->sign($body, 'outro-segredo'))->assertStatus(401);

        Log::shouldHaveReceived('warning')
            ->with('Webhook do WooCommerce recusado: assinatura inválida.', ['ip' => '127.0.0.1'])
            ->once();
    }

    public function test_pedido_ignorado_por_status_gera_info_com_pedido_e_status(): void
    {
        Log::spy();
        $order = $this->paidOrder();
        $order['status'] = 'pending';

        $this->signedPost($order)->assertStatus(200);

        Log::shouldHaveReceived('info')
            ->with('Pedido do WooCommerce ignorado por status.', ['pedido_id' => 1001, 'status' => 'pending'])
            ->once();
    }

    public function test_pedido_processado_gera_info_com_codigo_e_resultado(): void
    {
        Log::spy();

        $this->signedPost($this->paidOrder())->assertStatus(201);
        $this->signedPost($this->paidOrder())->assertStatus(200);

        Log::shouldHaveReceived('info')
            ->with('Webhook do WooCommerce processado.', ['pedido_id' => 1001, 'codigo' => 'WC-1001', 'resultado' => 'criada'])
            ->once();
        Log::shouldHaveReceived('info')
            ->with('Webhook do WooCommerce processado.', ['pedido_id' => 1001, 'codigo' => 'WC-1001', 'resultado' => 'repetida'])
            ->once();
    }

    private function signedPost(array $order): TestResponse
    {
        $body = $this->encode($order);

        return $this->postRaw($body, $this->sign($body));
    }

    private function postRaw(string $body, ?string $signature = null, string $contentType = 'application/json'): TestResponse
    {
        $server = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json'];

        if ($signature !== null) {
            $server['HTTP_X_WC_WEBHOOK_SIGNATURE'] = $signature;
        }

        return $this->call('POST', self::URL, [], [], [], $server, $body);
    }

    private function sign(string $body, string $secret = self::SECRET): string
    {
        return base64_encode(hash_hmac('sha256', $body, $secret, true));
    }

    private function encode(array $order): string
    {
        return json_encode($order, JSON_THROW_ON_ERROR);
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

    public function test_accepts_unsigned_ping_without_registering_anything(): void
    {
        $this->call('POST', '/api/v1/integrations/woocommerce/orders', content: 'webhook_id=1')
            ->assertOk()
            ->assertJsonPath('meta.status', 'ping');

        $this->assertDatabaseCount('purchases', 0);
    }
}
