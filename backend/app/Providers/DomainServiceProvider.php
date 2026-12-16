<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Auth\AuthService;
use App\Application\Dashboard\DashboardService;
use App\Application\Purchase\PurchaseService;
use App\Domain\Auth\Services\AuthServiceInterface;
use App\Domain\Customer\Repositories\CustomerRepositoryInterface;
use App\Domain\Product\Repositories\ProductRepositoryInterface;
use App\Domain\Purchase\Repositories\PurchaseRepositoryInterface;
use App\Domain\Purchase\Repositories\PurchaseStatisticsRepositoryInterface;
use App\Domain\Purchase\Services\DashboardServiceInterface;
use App\Domain\Purchase\Services\PurchaseServiceInterface;
use App\Infrastructure\Persistence\Repositories\EloquentCustomerRepository;
use App\Infrastructure\Persistence\Repositories\EloquentProductRepository;
use App\Infrastructure\Persistence\Repositories\EloquentPurchaseRepository;
use App\Infrastructure\Persistence\Repositories\EloquentPurchaseStatisticsRepository;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CustomerRepositoryInterface::class => EloquentCustomerRepository::class,
        ProductRepositoryInterface::class => EloquentProductRepository::class,
        PurchaseRepositoryInterface::class => EloquentPurchaseRepository::class,
        PurchaseStatisticsRepositoryInterface::class => EloquentPurchaseStatisticsRepository::class,
        PurchaseServiceInterface::class => PurchaseService::class,
        DashboardServiceInterface::class => DashboardService::class,
        AuthServiceInterface::class => AuthService::class,
    ];
}
