<?php

declare(strict_types=1);

namespace App\Infrastructure\Integration\WooCommerce;

final readonly class ReconciliationReport
{
    public function __construct(
        public int $found,
        public int $created,
        public int $alreadyRegistered,
        public int $skipped,
        public int $failed,
    ) {}
}
