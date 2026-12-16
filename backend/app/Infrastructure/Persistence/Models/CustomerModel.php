<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('customers')]
#[Fillable(['name', 'email', 'cpf'])]
final class CustomerModel extends Model
{
    /** @return HasMany<PurchaseModel, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(PurchaseModel::class, 'customer_id');
    }
}
