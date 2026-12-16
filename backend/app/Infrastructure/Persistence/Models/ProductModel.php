<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('products')]
#[Fillable(['name'])]
final class ProductModel extends Model
{
    /** @return HasMany<PurchaseItemModel, $this> */
    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItemModel::class, 'product_id');
    }
}
