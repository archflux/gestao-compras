<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Purchase\Purchase;
use App\Domain\Purchase\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Purchase $purchase */
        $purchase = $this->resource;

        return [
            'reference_code' => $purchase->referenceCode,
            'amount' => $purchase->amount->toDecimal(),
            'discount' => $purchase->discount->toDecimal(),
            'purchased_at' => $purchase->purchasedAt->format(DATE_ATOM),
            'notes' => $purchase->notes,
            'customer' => [
                'name' => $purchase->customer->name,
                'email' => $purchase->customer->email->value,
                'cpf' => $purchase->customer->cpf->value,
            ],
            'products' => array_map(
                static fn (PurchaseItem $item): array => [
                    'name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unitPrice->toDecimal(),
                    'total' => $item->total()->toDecimal(),
                ],
                $purchase->items,
            ),
        ];
    }
}
