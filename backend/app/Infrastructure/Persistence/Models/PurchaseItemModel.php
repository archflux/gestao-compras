<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('purchase_items')]
#[Fillable(['purchase_id', 'product_id', 'quantity', 'unit_price_cents'])]
final class PurchaseItemModel extends Model
{
    /** @return BelongsTo<PurchaseModel, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(PurchaseModel::class, 'purchase_id');
    }

    /** @return BelongsTo<ProductModel, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
        ];
    }
}
