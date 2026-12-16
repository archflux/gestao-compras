<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Purchase\Services\DashboardServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseFilterRequest;
use App\Http\Resources\CustomerTotalsResource;
use App\Http\Resources\PageResponse;
use App\Http\Resources\ProductTotalsResource;
use App\Http\Resources\PurchaseSummaryResource;
use Illuminate\Http\JsonResponse;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardServiceInterface $dashboard,
    ) {}

    public function summary(PurchaseFilterRequest $request): JsonResponse
    {
        return PurchaseSummaryResource::make($this->dashboard->summary($request->criteria()))->response();
    }

    public function customers(PurchaseFilterRequest $request): JsonResponse
    {
        $page = $this->dashboard->totalsByCustomer($request->criteria(), $request->pageRequest());

        return PageResponse::make($page, CustomerTotalsResource::class);
    }

    public function products(PurchaseFilterRequest $request): JsonResponse
    {
        $page = $this->dashboard->totalsByProduct($request->criteria(), $request->pageRequest());

        return PageResponse::make($page, ProductTotalsResource::class);
    }
}
