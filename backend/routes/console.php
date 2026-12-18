<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('integration:token {name : Nome do token}', function (string $name): void {
    // Usuário técnico sem senha conhecida: acesso apenas pelo token emitido aqui.
    $user = User::query()->firstOrCreate(
        ['email' => 'integration@local'],
        ['name' => 'Integração', 'password' => Str::random(64)],
    );

    $this->line($user->createToken($name, ['purchases:write'])->plainTextToken);
})->purpose('Cria um token de integração com a permissão purchases:write');

Schedule::command('woocommerce:reconcile')->everyFiveMinutes()->withoutOverlapping();
