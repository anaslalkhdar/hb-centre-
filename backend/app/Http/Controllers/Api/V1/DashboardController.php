<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Services\DashboardMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        $this->authorize('dashboard.view');
        $payload = $metrics->forUser($request->user());
        $payload['today_appointments'] = AppointmentResource::collection($payload['today_appointments'])->resolve();

        return response()->json(['data' => $payload]);
    }
}
