<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Purchase\Data\CustomerTotals;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CustomerTotalsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var CustomerTotals $totals */
        $totals = $this->resource;

        return [
            'customer' => [
                'name' => $totals->name,
                'email' => $totals->email,
                'cpf' => $totals->cpf,
            ],
            'purchase_count' => $totals->purchaseCount,
            'total_amount' => $totals->totalAmount->toDecimal(),
            'average_amount' => $totals->averageAmount->toDecimal(),
        ];
    }
}
