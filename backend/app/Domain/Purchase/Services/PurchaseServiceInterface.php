<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Services;

use App\Domain\Purchase\Data\NewPurchase;
use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Data\RegistrationResult;
use App\Domain\Purchase\Purchase;

interface PurchaseServiceInterface
{
    /** Idempotente: código de referência repetido devolve a compra original com created = false. */
    public function register(NewPurchase $data): RegistrationResult;

    /** @return Page<Purchase> */
    public function search(PurchaseCriteria $criteria, PageRequest $page): Page;
}
