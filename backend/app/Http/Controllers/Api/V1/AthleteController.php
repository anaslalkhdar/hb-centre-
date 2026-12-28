<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AthleteRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\AthletePackageResource;
use App\Http\Resources\AthleteResource;
use App\Http\Resources\CareSessionResource;
use App\Http\Resources\PaymentResource;
use App\Models\Athlete;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AthleteController extends Controller
{
    private const MEDICAL = ['medical_history', 'current_injury', 'clinical_notes'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Athlete::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'sport' => ['nullable', 'string', 'max:80'],
            'level' => ['nullable', 'string', 'max:40'],
            'gender' => ['nullable', 'string', 'max:20'],
            'booking_source' => ['nullable', 'string', 'max:40'],
            'has_active_package' => ['nullable', 'boolean'],
        ]);

        $athletes = Athlete::query()
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('sport', 'like', $like)
                        ->orWhere('club', 'like', $like);
                });
            })
            ->when($filters['sport'] ?? null, fn ($query, $sport) => $query->where('sport', $sport))
            ->when($filters['level'] ?? null, fn ($query, $level) => $query->where('level', $level))
            ->when($filters['gender'] ?? null, fn ($query, $gender) => $query->where('gender', $gender))
            ->when($filters['booking_source'] ?? null, fn ($query, $source) => $query->where('booking_source', $source))
            ->when($request->boolean('has_active_package'), fn ($query) => $query->whereHas(
                'packages',
                fn ($query) => $query->where('status', 'active'),
            ))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return AthleteResource::collection($athletes);
    }

    public function store(AthleteRequest $request, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', Athlete::class);
        $athlete = Athlete::query()->create([
            ...$this->writable($request),
            'created_by' => $request->user()->id,
        ]);
        $audit->log('athlete.created', $athlete, $athlete->id);

        return (new AthleteResource($athlete))->withMedical(true)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Athlete $athlete, AuditLogger $audit): AthleteResource
    {
        $this->authorize('view', $athlete);
        $audit->log('athlete.viewed', $athlete, $athlete->id);

        return (new AthleteResource($athlete))->withMedical(true);
    }

    public function update(AthleteRequest $request, Athlete $athlete, AuditLogger $audit): AthleteResource
    {
        $this->authorize('update', $athlete);
        $athlete->fill($this->writable($request));
        $names = array_keys($athlete->getDirty());
        $athlete->save();
        $audit->log('athlete.updated', $athlete, $athlete->id, $names);

        return (new AthleteResource($athlete))->withMedical(true);
    }

    public function destroy(Athlete $athlete, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $athlete);
        $athlete->delete();
        $audit->log('athlete.deleted', $athlete, $athlete->id);

        return response()->json(['message' => 'Athlète archivé.']);
    }

    public function export(Athlete $athlete, AuditLogger $audit): JsonResponse
    {
        $this->authorize('export', $athlete);
        $audit->log('athlete.exported', $athlete, $athlete->id);

        return response()->json([
            'data' => [
                'athlete' => (new AthleteResource($athlete))->withMedical(true)->resolve(),
                'appointments' => AppointmentResource::collection(
                    $athlete->appointments()->with(['practitioner.practitionerProfile', 'resource'])->orderBy('starts_at')->get(),
                )->resolve(),
                'care_sessions' => CareSessionResource::collection(
                    $athlete->careSessions()->with(['technique', 'practitioner', 'package.plan'])->orderBy('performed_at')->get(),
                )->resolve(),
                'packages' => AthletePackageResource::collection(
                    $athlete->packages()->with('plan')->orderByDesc('purchased_at')->get(),
                )->resolve(),
                'payments' => PaymentResource::collection(
                    $athlete->payments()->with('service')->orderByDesc('paid_at')->get(),
                )->resolve(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function writable(AthleteRequest $request): array
    {
        $data = $request->validated();
        if (! $request->user()->can('athletes.update_medical') && ! $request->isMethod('POST')) {
            foreach (self::MEDICAL as $field) {
                unset($data[$field]);
            }
        }

        if ($request->isMethod('POST') && ! $request->user()->can('athletes.update_medical')) {
            foreach (self::MEDICAL as $field) {
                unset($data[$field]);
            }
        }

        return $data;
    }
}
