<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Cria o usuário administrador a partir das variáveis ADMIN_EMAIL e ADMIN_PASSWORD.
     * Executável várias vezes sem duplicar o usuário.
     */
    public function run(): void
    {
        $email = config('services.admin.email');
        $password = config('services.admin.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            $this->command?->warn('ADMIN_EMAIL e ADMIN_PASSWORD não configurados; usuário administrador não criado.');

            return;
        }

        User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Administrador', 'password' => $password],
        );
    }
}
