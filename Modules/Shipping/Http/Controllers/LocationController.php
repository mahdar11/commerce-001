<?php

declare(strict_types=1);

namespace Modules\Shipping\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Shipping\Http\Requests\LocationSearchRequest;
use Modules\Shipping\Infrastructure\Queries\LocationSearch;

final class LocationController
{
    public function index(LocationSearchRequest $request, LocationSearch $search): JsonResponse
    {
        return response()->json(['data' => $search->search((string) $request->string('q'))]);
    }
}
