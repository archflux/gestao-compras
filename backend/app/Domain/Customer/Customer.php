<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Customer\ValueObjects\Email;

final readonly class Customer
{
    public function __construct(
        public string $name,
        public Email $email,
        public Cpf $cpf,
        public ?int $id = null,
    ) {}
}
