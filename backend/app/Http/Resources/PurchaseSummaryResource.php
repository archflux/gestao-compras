<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Purchase\Data\PurchaseSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PurchaseSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PurchaseSummary $summary */
        $summary = $this->resource;

        return [
            'purchase_count' => $summary->purchaseCount,
            'total_amount' => $summary->totalAmount->toDecimal(),
            'average_amount' => $summary->averageAmount->toDecimal(),
            'total_discount' => $summary->totalDiscount->toDecimal(),
            'average_discount' => $summary->averageDiscount->toDecimal(),
            'total_products_quantity' => $summary->totalProductsQuantity,
            'total_products_value' => $summary->totalProductsValue->toDecimal(),
            'average_product_value' => $summary->averageProductValue->toDecimal(),
        ];
    }
}
