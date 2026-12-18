<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Purchase\Services\PurchaseServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseFilterRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Resources\PageResponse;
use App\Http\Resources\PurchaseResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class PurchaseController extends Controller
{
    public function __construct(
        private readonly PurchaseServiceInterface $purchases,
    ) {}

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        $result = $this->purchases->register($request->toNewPurchase());

        Log::info('Compra registrada pela API.', [
            'codigo' => $result->purchase->referenceCode,
            'resultado' => $result->created ? 'criada' : 'repetida',
        ]);

        return PurchaseResource::make($result->purchase)
            ->additional(['meta' => ['status' => $result->created ? 'created' : 'ignored']])
            ->response()
            ->setStatusCode($result->created ? Response::HTTP_CREATED : Response::HTTP_OK);
    }

    public function index(PurchaseFilterRequest $request): JsonResponse
    {
        $page = $this->purchases->search($request->criteria(), $request->pageRequest());

        return PageResponse::make($page, PurchaseResource::class);
    }
}
