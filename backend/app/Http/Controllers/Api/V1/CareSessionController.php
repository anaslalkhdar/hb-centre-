<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CareSessionRequest;
use App\Http\Requests\UpdateCareSessionRequest;
use App\Http\Resources\CareSessionResource;
use App\Models\CareSession;
use App\Services\AuditLogger;
use App\Services\CareSessionRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CareSessionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CareSession::class);
        $filters = $request->validate([
            'athlete_id' => ['nullable', 'integer'],
        ]);

        $sessions = CareSession::query()
            ->with(['technique', 'practitioner', 'package.plan', 'athlete'])
            ->when($filters['athlete_id'] ?? null, fn ($query, $id) => $query->where('athlete_id', $id))
            ->orderByDesc('performed_at')
            ->paginate(20);

        return CareSessionResource::collection($sessions);
    }

    public function store(CareSessionRequest $request, CareSessionRecorder $recorder, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', CareSession::class);
        $session = $recorder->record($request->validated(), $request->user());
        $audit->log('care_session.created', $session, $session->athlete_id);

        return (new CareSessionResource($session))->response()->setStatusCode(201);
    }

    public function update(UpdateCareSessionRequest $request, CareSession $careSession, CareSessionRecorder $recorder, AuditLogger $audit): CareSessionResource
    {
        $this->authorize('update', $careSession);
        $updated = $recorder->update($careSession, $request->validated());
        $audit->log('care_session.updated', $updated, $updated->athlete_id, array_keys($request->validated()));

        return new CareSessionResource($updated);
    }

    public function destroy(Request $request, CareSession $careSession, CareSessionRecorder $recorder, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $careSession);
        $athleteId = $careSession->athlete_id;
        $recorder->delete($careSession, $request->user());
        $audit->log('care_session.deleted', $careSession, $athleteId);

        return response()->json(['message' => 'Séance supprimée. Le crédit du forfait a été restauré.']);
    }
}
