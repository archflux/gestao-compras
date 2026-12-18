<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use Illuminate\Contracts\Auth\Authenticatable;

interface AuthServiceInterface
{
    /**
     * @return array{token: string, user: array{name: string, email: string}, user_id: int}|null null quando as credenciais forem inválidas
     */
    public function login(string $email, string $password): ?array;

    /** Revoga o token usado na requisição atual. */
    public function logout(Authenticatable $user): void;
}
