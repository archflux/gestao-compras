<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\WooCommerceWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Autenticada por assinatura HMAC do WooCommerce, não por Sanctum.
Route::post('integrations/woocommerce/orders', WooCommerceWebhookController::class);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::post('purchases', [PurchaseController::class, 'store'])->middleware('ability:purchases:write');
    Route::get('purchases', [PurchaseController::class, 'index'])->middleware('ability:purchases:read');

    Route::prefix('dashboard')->middleware('ability:purchases:read')->group(function (): void {
        Route::get('summary', [DashboardController::class, 'summary']);
        Route::get('customers', [DashboardController::class, 'customers']);
        Route::get('products', [DashboardController::class, 'products']);
    });
});
