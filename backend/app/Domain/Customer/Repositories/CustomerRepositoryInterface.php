<?php

declare(strict_types=1);

namespace App\Domain\Customer\Repositories;

use App\Domain\Customer\Customer;

interface CustomerRepositoryInterface
{
    /** Cria ou atualiza o cliente identificado pelo CPF e devolve a instância com id. */
    public function upsertByCpf(Customer $customer): Customer;
}
