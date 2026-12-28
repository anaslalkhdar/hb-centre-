<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('audit.view');
        $filters = $request->validate([
            'athlete_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
        ]);

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->when($filters['athlete_id'] ?? null, fn ($query, $id) => $query->where('athlete_id', $id))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->orderByDesc('created_at')
            ->paginate(30);

        return JsonResource::collection($logs)->additional([]);
    }
}
