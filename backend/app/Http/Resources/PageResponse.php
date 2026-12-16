<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Purchase\Data\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

final class PageResponse
{
    /** @param class-string<JsonResource> $resourceClass */
    public static function make(Page $page, string $resourceClass): JsonResponse
    {
        return response()->json([
            'data' => $resourceClass::collection($page->items),
            'meta' => [
                'current_page' => $page->request->page,
                'per_page' => $page->request->perPage,
                'total' => $page->total,
                'last_page' => $page->lastPage(),
            ],
        ]);
    }
}
