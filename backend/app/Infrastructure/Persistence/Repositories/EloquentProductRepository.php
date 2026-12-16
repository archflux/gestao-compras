<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Product\Product;
use App\Domain\Product\Repositories\ProductRepositoryInterface;
use App\Infrastructure\Persistence\Models\ProductModel;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function firstOrCreateByName(string $name): Product
    {
        // createOrFirst usa savepoint dentro de transação e recupera o registro em caso de corrida.
        $model = ProductModel::query()->createOrFirst(['name' => $name]);

        return new Product(name: $model->name, id: $model->id);
    }
}
