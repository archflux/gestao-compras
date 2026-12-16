<?php

declare(strict_types=1);

namespace App\Domain\Purchase\Services;

use App\Domain\Purchase\Data\CustomerTotals;
use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\ProductTotals;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Data\PurchaseSummary;

interface DashboardServiceInterface
{
    public function summary(PurchaseCriteria $criteria): PurchaseSummary;

    /** @return Page<CustomerTotals> */
    public function totalsByCustomer(PurchaseCriteria $criteria, PageRequest $page): Page;

    /** @return Page<ProductTotals> */
    public function totalsByProduct(PurchaseCriteria $criteria, PageRequest $page): Page;
}
