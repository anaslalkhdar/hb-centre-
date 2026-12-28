<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\PractitionerProfile;
use App\Services\AppointmentScheduler;
use App\Services\AuditLogger;
use App\Support\CenterTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AppointmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Appointment::class);
        $filters = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date'],
            'practitioner_id' => ['nullable', 'integer'],
            'resource_id' => ['nullable', 'integer'],
        ]);

        $from = CenterTime::parse($filters['from'])->startOfDay()->utc();
        $to = CenterTime::parse($filters['to'])->endOfDay()->utc();

        $appointments = Appointment::query()
            ->with(['athlete', 'practitioner.practitionerProfile', 'resource'])
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->when($filters['practitioner_id'] ?? null, fn ($query, $id) => $query->where('practitioner_id', $id))
            ->when($filters['resource_id'] ?? null, fn ($query, $id) => $query->where('resource_id', $id))
            ->orderBy('starts_at')
            ->limit(500)
            ->get();

        return AppointmentResource::collection($appointments);
    }

    public function practitioners(): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $rows = PractitionerProfile::query()
            ->with('user')
            ->where('is_bookable', true)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->get()
            ->map(fn (PractitionerProfile $profile) => [
                'id' => $profile->user_id,
                'name' => $profile->user->name,
                'specialty' => $profile->specialty->value,
                'calendar_color' => $profile->calendar_color,
            ])
            ->values();

        return response()->json(['data' => $rows]);
    }

    public function store(AppointmentRequest $request, AppointmentScheduler $scheduler, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', Appointment::class);
        $appointment = $scheduler->create($request->validated(), $request->user());
        $audit->log('appointment.created', $appointment, $appointment->athlete_id);

        return (new AppointmentResource($appointment))->response()->setStatusCode(201);
    }

    public function update(AppointmentRequest $request, Appointment $appointment, AppointmentScheduler $scheduler, AuditLogger $audit): AppointmentResource
    {
        $this->authorize('update', $appointment);
        $updated = $scheduler->update($appointment, $request->validated());
        $audit->log('appointment.updated', $updated, $updated->athlete_id, array_keys($request->validated()));

        return new AppointmentResource($updated);
    }

    public function destroy(Appointment $appointment, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $appointment);
        $athleteId = $appointment->athlete_id;
        $appointment->delete();
        $audit->log('appointment.deleted', $appointment, $athleteId);

        return response()->json(['message' => 'Rendez-vous supprimé.']);
    }
}
