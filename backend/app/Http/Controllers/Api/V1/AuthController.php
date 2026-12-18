<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\Services\AuthServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Resources\UserResource;
use App\Http\Support\EmailMask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $auth,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $result = $this->auth->login($email, $request->string('password')->toString());

        if ($result === null) {
            Log::warning('Falha de login.', ['ip' => $request->ip(), 'email' => EmailMask::apply($email)]);

            return response()->json(['message' => 'E-mail ou senha inválidos.'], 422);
        }

        Log::info('Login realizado.', ['usuario_id' => $result['user_id'], 'ip' => $request->ip()]);

        return AuthTokenResource::make($result)->response();
    }

    public function me(Request $request): JsonResponse
    {
        return UserResource::make($request->user())->response();
    }

    public function logout(Request $request): Response
    {
        $usuarioId = $request->user()?->getAuthIdentifier();

        $this->auth->logout($request->user());

        Log::info('Logout realizado.', ['usuario_id' => $usuarioId]);

        return response()->noContent();
    }
}
