<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Purchase\Data\ProductTotals;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProductTotalsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ProductTotals $totals */
        $totals = $this->resource;

        return [
            'product' => [
                'name' => $totals->name,
            ],
            'quantity' => $totals->quantity,
            'purchase_count' => $totals->purchaseCount,
            'total_amount' => $totals->totalAmount->toDecimal(),
            'average_amount' => $totals->averageAmount->toDecimal(),
        ];
    }
}
