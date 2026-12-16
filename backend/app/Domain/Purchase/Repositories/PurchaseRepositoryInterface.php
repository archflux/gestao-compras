<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Repositories;

use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Exceptions\DuplicatePurchaseException;
use App\Domain\Purchase\Purchase;

interface PurchaseRepositoryInterface
{
    public function findByReferenceCode(string $referenceCode): ?Purchase;

    /**
     * Persiste compra e itens; cliente e produtos já devem ter id.
     *
     * @throws DuplicatePurchaseException
     */
    public function save(Purchase $purchase): Purchase;

    /** @return Page<Purchase> ordenada da compra mais recente para a mais antiga */
    public function search(PurchaseCriteria $criteria, PageRequest $page): Page;
}
