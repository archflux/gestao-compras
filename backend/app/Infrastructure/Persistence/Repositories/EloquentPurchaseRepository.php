<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Customer\Customer;
use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Customer\ValueObjects\Email;
use App\Domain\Product\Product;
use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Exceptions\DuplicatePurchaseException;
use App\Domain\Purchase\Purchase;
use App\Domain\Purchase\PurchaseItem;
use App\Domain\Purchase\Repositories\PurchaseRepositoryInterface;
use App\Domain\Shared\ValueObjects\Money;
use App\Infrastructure\Persistence\Models\PurchaseItemModel;
use App\Infrastructure\Persistence\Models\PurchaseModel;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class EloquentPurchaseRepository implements PurchaseRepositoryInterface
{
    private const array RELATIONS = ['customer', 'items.product'];

    public function __construct(private readonly PurchaseFilter $filter) {}

    public function findByReferenceCode(string $referenceCode): ?Purchase
    {
        $model = PurchaseModel::query()
            ->with(self::RELATIONS)
            ->where('reference_code', $referenceCode)
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function save(Purchase $purchase): Purchase
    {
        // O savepoint do DB::transaction mantém a transação externa utilizável após a violação de unicidade.
        try {
            return DB::transaction(function () use ($purchase): Purchase {
                $model = PurchaseModel::query()->create([
                    'reference_code' => $purchase->referenceCode,
                    'customer_id' => $purchase->customer->id,
                    'amount_cents' => $purchase->amount->cents,
                    'discount_cents' => $purchase->discount->cents,
                    // A coluna é gravada sem offset, então o instante é convertido para o fuso da conexão.
                    'purchased_at' => $purchase->purchasedAt->setTimezone(new DateTimeZone(config('app.timezone'))),
                    'notes' => $purchase->notes,
                ]);

                $model->items()->createMany(array_map(
                    static fn (PurchaseItem $item): array => [
                        'product_id' => $item->product->id,
                        'quantity' => $item->quantity,
                        'unit_price_cents' => $item->unitPrice->cents,
                    ],
                    $purchase->items,
                ));

                return new Purchase(
                    referenceCode: $purchase->referenceCode,
                    amount: $purchase->amount,
                    discount: $purchase->discount,
                    purchasedAt: $purchase->purchasedAt,
                    customer: $purchase->customer,
                    items: $purchase->items,
                    notes: $purchase->notes,
                    id: $model->id,
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw new DuplicatePurchaseException($purchase->referenceCode);
        }
    }

    public function search(PurchaseCriteria $criteria, PageRequest $page): Page
    {
        $query = PurchaseModel::query()
            ->join('customers', 'customers.id', '=', 'purchases.customer_id')
            ->select('purchases.*');

        $this->filter->apply($query, $criteria);

        $total = $query->count();

        $models = $query
            ->with(self::RELATIONS)
            ->orderByDesc('purchases.purchased_at')
            ->orderByDesc('purchases.id')
            ->offset($page->offset())
            ->limit($page->perPage)
            ->get();

        return new Page(
            items: $models->map(fn (PurchaseModel $model): Purchase => $this->toDomain($model))->values()->all(),
            total: $total,
            request: $page,
        );
    }

    private function toDomain(PurchaseModel $model): Purchase
    {
        $items = $model->items->map(fn (PurchaseItemModel $item): PurchaseItem => new PurchaseItem(
            product: new Product(name: $item->product->name, id: $item->product->id),
            quantity: $item->quantity,
            unitPrice: Money::fromCents($item->unit_price_cents),
        ))->values()->all();

        return new Purchase(
            referenceCode: $model->reference_code,
            amount: Money::fromCents($model->amount_cents),
            discount: Money::fromCents($model->discount_cents),
            purchasedAt: DateTimeImmutable::createFromInterface($model->purchased_at),
            customer: new Customer(
                name: $model->customer->name,
                email: Email::fromString($model->customer->email),
                cpf: Cpf::fromString($model->customer->cpf),
                id: $model->customer->id,
            ),
            items: $items,
            notes: $model->notes,
            id: $model->id,
        );
    }
}
