<?php

declare(strict_types=1);

namespace App\Domain\Product\Repositories;

use App\Domain\Product\Product;

interface ProductRepositoryInterface
{
    /** Devolve o produto com o nome informado, criando-o quando não existir. */
    public function firstOrCreateByName(string $name): Product;
}
