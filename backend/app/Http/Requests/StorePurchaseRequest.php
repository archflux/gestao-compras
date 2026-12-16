<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Purchase\Data\NewPurchase;
use App\Http\Rules\ValidCpf;
use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'reference_code' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['required', 'numeric', 'min:0'],
            'purchased_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.email' => ['required', 'string', 'email', 'max:255'],
            'customer.cpf' => ['required', 'string', new ValidCpf],
            'products' => ['required', 'array', 'min:1'],
            'products.*.name' => ['required', 'string', 'max:255'],
            'products.*.quantity' => ['required', 'integer', 'min:1'],
            'products.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function toNewPurchase(): NewPurchase
    {
        $data = $this->validated();

        return new NewPurchase(
            referenceCode: $data['reference_code'],
            amount: (string) $data['amount'],
            discount: (string) $data['discount'],
            purchasedAt: new DateTimeImmutable($data['purchased_at']),
            customer: [
                'name' => $data['customer']['name'],
                'email' => $data['customer']['email'],
                'cpf' => $data['customer']['cpf'],
            ],
            products: array_map(
                static fn (array $product): array => [
                    'name' => $product['name'],
                    'quantity' => (int) $product['quantity'],
                    'unit_price' => (string) $product['unit_price'],
                ],
                $data['products'],
            ),
            notes: $data['notes'] ?? null,
        );
    }
}
