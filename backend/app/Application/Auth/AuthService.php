<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Auth\Services\AuthServiceInterface;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

final class AuthService implements AuthServiceInterface
{
    public function login(string $email, string $password): ?array
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            return null;
        }

        $expiration = config('sanctum.expiration');

        $token = $user->createToken(
            'login',
            ['purchases:read', 'purchases:write'],
            $expiration ? now()->addMinutes((int) $expiration) : null,
        );

        return [
            'token' => $token->plainTextToken,
            'user' => ['name' => $user->name, 'email' => $user->email],
            'user_id' => $user->id,
        ];
    }

    public function logout(Authenticatable $user): void
    {
        if (! $user instanceof User) {
            return;
        }

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
