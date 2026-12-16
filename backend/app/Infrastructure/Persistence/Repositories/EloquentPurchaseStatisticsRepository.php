<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Purchase\Data\CustomerTotals;
use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\ProductTotals;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Data\PurchaseSummary;
use App\Domain\Purchase\Repositories\PurchaseStatisticsRepositoryInterface;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentPurchaseStatisticsRepository implements PurchaseStatisticsRepositoryInterface
{
    public function __construct(private readonly PurchaseFilter $filter) {}

    public function summary(PurchaseCriteria $criteria): PurchaseSummary
    {
        $purchases = $this->purchasesQuery($criteria)
            ->selectRaw(
                'COUNT(*) AS purchase_count, '
                .'COALESCE(SUM(purchases.amount_cents), 0) AS total_amount, '
                .'COALESCE(SUM(purchases.discount_cents), 0) AS total_discount',
            )
            ->first();

        $products = $this->itemsQuery($criteria)
            ->selectRaw(
                'COALESCE(SUM(purchase_items.quantity), 0) AS quantity, '
                .'COALESCE(SUM(purchase_items.quantity * purchase_items.unit_price_cents), 0) AS total_value',
            )
            ->first();

        // Agregados do PostgreSQL (SUM/COUNT de bigint) chegam como string.
        $count = (int) $purchases->purchase_count;
        $totalAmount = (int) $purchases->total_amount;
        $totalDiscount = (int) $purchases->total_discount;
        $quantity = (int) $products->quantity;
        $productsValue = (int) $products->total_value;

        return new PurchaseSummary(
            purchaseCount: $count,
            totalAmount: Money::fromCents($totalAmount),
            averageAmount: Money::fromCents($this->average($totalAmount, $count)),
            totalDiscount: Money::fromCents($totalDiscount),
            averageDiscount: Money::fromCents($this->average($totalDiscount, $count)),
            totalProductsQuantity: $quantity,
            totalProductsValue: Money::fromCents($productsValue),
            averageProductValue: Money::fromCents($this->average($productsValue, $quantity)),
        );
    }

    public function totalsByCustomer(PurchaseCriteria $criteria, PageRequest $page): Page
    {
        $query = $this->purchasesQuery($criteria)
            ->selectRaw(
                'customers.name, customers.email, customers.cpf, '
                .'COUNT(purchases.id) AS purchase_count, '
                .'SUM(purchases.amount_cents) AS total_amount',
            )
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.cpf');

        $total = (int) DB::table(clone $query, 'grouped')->count();

        $items = $query
            ->orderByDesc('total_amount')
            ->orderBy('customers.id')
            ->offset($page->offset())
            ->limit($page->perPage)
            ->get()
            ->map(function (object $row): CustomerTotals {
                $totalAmount = (int) $row->total_amount;
                $purchaseCount = (int) $row->purchase_count;

                return new CustomerTotals(
                    name: $row->name,
                    email: $row->email,
                    cpf: $row->cpf,
                    purchaseCount: $purchaseCount,
                    totalAmount: Money::fromCents($totalAmount),
                    averageAmount: Money::fromCents($this->average($totalAmount, $purchaseCount)),
                );
            })
            ->values()
            ->all();

        return new Page(items: $items, total: $total, request: $page);
    }

    public function totalsByProduct(PurchaseCriteria $criteria, PageRequest $page): Page
    {
        // COUNT(DISTINCT) evita contar a mesma compra mais de uma vez quando um produto aparece em duas linhas.
        $query = $this->itemsQuery($criteria)
            ->join('products', 'products.id', '=', 'purchase_items.product_id')
            ->selectRaw(
                'products.name, '
                .'SUM(purchase_items.quantity) AS quantity, '
                .'COUNT(DISTINCT purchase_items.purchase_id) AS purchase_count, '
                .'SUM(purchase_items.quantity * purchase_items.unit_price_cents) AS total_amount',
            )
            ->groupBy('products.id', 'products.name');

        $total = (int) DB::table(clone $query, 'grouped')->count();

        $items = $query
            ->orderByDesc('total_amount')
            ->orderBy('products.id')
            ->offset($page->offset())
            ->limit($page->perPage)
            ->get()
            ->map(function (object $row): ProductTotals {
                $totalAmount = (int) $row->total_amount;
                $purchaseCount = (int) $row->purchase_count;

                return new ProductTotals(
                    name: $row->name,
                    quantity: (int) $row->quantity,
                    purchaseCount: $purchaseCount,
                    totalAmount: Money::fromCents($totalAmount),
                    averageAmount: Money::fromCents($this->average($totalAmount, $purchaseCount)),
                );
            })
            ->values()
            ->all();

        return new Page(items: $items, total: $total, request: $page);
    }

    private function purchasesQuery(PurchaseCriteria $criteria): Builder
    {
        $query = DB::table('purchases')
            ->join('customers', 'customers.id', '=', 'purchases.customer_id');

        $this->filter->apply($query, $criteria);

        return $query;
    }

    private function itemsQuery(PurchaseCriteria $criteria): Builder
    {
        $query = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->join('customers', 'customers.id', '=', 'purchases.customer_id');

        $this->filter->apply($query, $criteria);

        return $query;
    }

    /** Média inteira arredondada para o centavo mais próximo (metade para cima); zero quando não há base. */
    private function average(int $total, int $count): int
    {
        if ($count === 0) {
            return 0;
        }

        return intdiv(2 * $total + $count, 2 * $count);
    }
}
