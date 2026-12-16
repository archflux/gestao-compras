<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Data;

final readonly class PageRequest
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 15,
    ) {}

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
