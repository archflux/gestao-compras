<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('purchases')]
#[Fillable(['reference_code', 'customer_id', 'amount_cents', 'discount_cents', 'purchased_at', 'notes'])]
final class PurchaseModel extends Model
{
    /** @return BelongsTo<CustomerModel, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerModel::class, 'customer_id');
    }

    /** @return HasMany<PurchaseItemModel, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItemModel::class, 'purchase_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'amount_cents' => 'integer',
            'discount_cents' => 'integer',
            'purchased_at' => 'datetime',
        ];
    }
}
