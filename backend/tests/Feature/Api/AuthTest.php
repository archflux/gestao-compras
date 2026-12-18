<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'operador@example.com';

    private const PASSWORD = 'senha-teste-123';

    protected function setUp(): void
    {
        parent::setUp();

        User::query()->create([
            'name' => 'Operador',
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);
    }

    public function test_login_devolve_token_com_ability_de_leitura_e_expiracao(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.name', 'Operador')
            ->assertJsonPath('data.user.email', self::EMAIL);

        $token = PersonalAccessToken::findToken($response->json('data.token'));

        $this->assertNotNull($token);
        $this->assertSame(['purchases:read', 'purchases:write'], $token->abilities);
        $this->assertNotNull($token->expires_at);
    }

    public function test_login_ignora_caixa_do_email(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'OPERADOR@example.com',
            'password' => self::PASSWORD,
        ])->assertOk();
    }

    public function test_credencial_invalida_retorna_422_com_mensagem_em_portugues(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => self::EMAIL,
            'password' => 'senha-errada',
        ])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'E-mail ou senha inválidos.']);
    }

    public function test_login_sem_campos_retorna_erros_de_validacao(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_sexta_tentativa_de_login_no_minuto_retorna_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => self::EMAIL,
                'password' => 'senha-errada',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => self::EMAIL,
            'password' => 'senha-errada',
        ])->assertStatus(429);
    }

    public function test_me_devolve_nome_e_email_do_usuario_autenticado(): void
    {
        $token = $this->loginToken();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertExactJson(['data' => ['name' => 'Operador', 'email' => self::EMAIL]]);
    }

    public function test_me_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_logout_retorna_204_e_revoga_o_token(): void
    {
        $token = $this->loginToken();

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Limpa o guard cacheado pela requisição anterior para validar o token no banco.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_falha_de_login_gera_aviso_com_email_mascarado_e_sem_senha(): void
    {
        Log::spy();

        $this->postJson('/api/v1/auth/login', [
            'email' => self::EMAIL,
            'password' => 'senha-errada',
        ])->assertUnprocessable();

        Log::shouldHaveReceived('warning')
            ->with('Falha de login.', ['ip' => '127.0.0.1', 'email' => 'o***@example.com'])
            ->once();
    }

    public function test_login_realizado_gera_info_com_usuario_e_ip(): void
    {
        Log::spy();
        $usuarioId = User::query()->where('email', self::EMAIL)->value('id');

        $this->postJson('/api/v1/auth/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertOk();

        Log::shouldHaveReceived('info')
            ->with('Login realizado.', ['usuario_id' => $usuarioId, 'ip' => '127.0.0.1'])
            ->once();
    }

    public function test_logout_gera_info_com_usuario(): void
    {
        $token = $this->loginToken();
        $usuarioId = User::query()->where('email', self::EMAIL)->value('id');
        Log::spy();

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        Log::shouldHaveReceived('info')
            ->with('Logout realizado.', ['usuario_id' => $usuarioId])
            ->once();
    }

    private function loginToken(): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->json('data.token');
    }
}
