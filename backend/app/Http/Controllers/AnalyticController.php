<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AnalyticService;
use App\Services\RegionSpendingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticController extends Controller
{
    /**
 * @response array{items: list<array{code: string, value: float}>, unassigned: float}
 */
    public function regionSpending(Request $request, RegionSpendingService $service): JsonResponse
    {
        $request->validate(['level' => ['sometimes', 'integer', 'in:2,3']]);

        return response()->json($service->byPlaceOfPerformance($request->integer('level', 3)));
    }

    /**
     * @response list<array{year: int, count: int, value: float}>
     */
    public function yearlyAwards(AnalyticService $service): JsonResponse
    {
        return response()->json($service->yearlyAwards());
    }
}
