<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Nutrition\DailySummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DayController extends Controller
{
    public function show(Request $request, string $date, DailySummaryService $service): JsonResponse
    {
        abort_unless((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date), 404);

        return response()->json($service->forUserAndDate($request->user()->loadMissing('profile'), $date));
    }
}
