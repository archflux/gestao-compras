<?php

declare(strict_types=1);

namespace App\Application\Purchase;

use App\Domain\Customer\Customer;
use App\Domain\Customer\Repositories\CustomerRepositoryInterface;
use App\Domain\Customer\ValueObjects\Cpf;
use App\Domain\Customer\ValueObjects\Email;
use App\Domain\Product\Repositories\ProductRepositoryInterface;
use App\Domain\Purchase\Data\NewPurchase;
use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Data\RegistrationResult;
use App\Domain\Purchase\Exceptions\DuplicatePurchaseException;
use App\Domain\Purchase\Purchase;
use App\Domain\Purchase\PurchaseItem;
use App\Domain\Purchase\Repositories\PurchaseRepositoryInterface;
use App\Domain\Purchase\Services\PurchaseServiceInterface;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

final class PurchaseService implements PurchaseServiceInterface
{
    public function __construct(
        private readonly PurchaseRepositoryInterface $purchases,
        private readonly CustomerRepositoryInterface $customers,
        private readonly ProductRepositoryInterface $products,
    ) {}

    public function register(NewPurchase $data): RegistrationResult
    {
        $existing = $this->purchases->findByReferenceCode($data->referenceCode);

        if ($existing !== null) {
            return new RegistrationResult($existing, false);
        }

        // A violação de unicidade é tratada fora da transação: o rollback desfaz cliente e produtos do envio perdedor.
        try {
            $purchase = DB::transaction(fn (): Purchase => $this->persist($data));
        } catch (DuplicatePurchaseException $exception) {
            $original = $this->purchases->findByReferenceCode($data->referenceCode) ?? throw $exception;

            return new RegistrationResult($original, false);
        }

        return new RegistrationResult($purchase, true);
    }

    public function search(PurchaseCriteria $criteria, PageRequest $page): Page
    {
        return $this->purchases->search($criteria, $page);
    }

    private function persist(NewPurchase $data): Purchase
    {
        $customer = $this->customers->upsertByCpf(new Customer(
            name: $data->customer['name'],
            email: Email::fromString($data->customer['email']),
            cpf: Cpf::fromString($data->customer['cpf']),
        ));

        $items = [];
        foreach ($data->products as $line) {
            $items[] = new PurchaseItem(
                product: $this->products->firstOrCreateByName($line['name']),
                quantity: $line['quantity'],
                unitPrice: Money::fromDecimal($line['unit_price']),
            );
        }

        return $this->purchases->save(new Purchase(
            referenceCode: $data->referenceCode,
            amount: Money::fromDecimal($data->amount),
            discount: Money::fromDecimal($data->discount),
            purchasedAt: $data->purchasedAt,
            customer: $customer,
            items: $items,
            notes: $data->notes,
        ));
    }
}
