<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

use App\Domain\Purchase\Purchase;

final readonly class RegistrationResult
{
    public function __construct(
        public Purchase $purchase,
        public bool $created,
    ) {}
}
