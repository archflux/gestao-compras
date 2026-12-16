<?php

declare(strict_types=1);

namespace App\Application\Dashboard;

use App\Domain\Purchase\Data\Page;
use App\Domain\Purchase\Data\PageRequest;
use App\Domain\Purchase\Data\PurchaseCriteria;
use App\Domain\Purchase\Data\PurchaseSummary;
use App\Domain\Purchase\Repositories\PurchaseStatisticsRepositoryInterface;
use App\Domain\Purchase\Services\DashboardServiceInterface;

final class DashboardService implements DashboardServiceInterface
{
    public function __construct(
        private readonly PurchaseStatisticsRepositoryInterface $statistics,
    ) {}

    public function summary(PurchaseCriteria $criteria): PurchaseSummary
    {
        return $this->statistics->summary($criteria);
    }

    public function totalsByCustomer(PurchaseCriteria $criteria, PageRequest $page): Page
    {
        return $this->statistics->totalsByCustomer($criteria, $page);
    }

    public function totalsByProduct(PurchaseCriteria $criteria, PageRequest $page): Page
    {
        return $this->statistics->totalsByProduct($criteria, $page);
    }
}
