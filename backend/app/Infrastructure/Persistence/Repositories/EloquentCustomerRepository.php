<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Customer\Customer;
use App\Domain\Customer\Repositories\CustomerRepositoryInterface;
use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Customer\ValueObjects\Email;
use App\Infrastructure\Persistence\Models\CustomerModel;

final class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function upsertByCpf(Customer $customer): Customer
    {
        // INSERT ... ON CONFLICT (cpf): atômico, sem corrida entre requisições concorrentes.
        $now = now();

        CustomerModel::query()->upsert(
            [[
                'name' => $customer->name,
                'email' => $customer->email->value,
                'cpf' => $customer->cpf->value,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['cpf'],
            ['name', 'email', 'updated_at'],
        );

        $model = CustomerModel::query()->where('cpf', $customer->cpf->value)->sole();

        return new Customer(
            name: $model->name,
            email: Email::fromString($model->email),
            cpf: Cpf::fromString($model->cpf),
            id: $model->id,
        );
    }
}
