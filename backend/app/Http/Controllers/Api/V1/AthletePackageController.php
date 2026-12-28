<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PackageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SellPackageRequest;
use App\Http\Resources\AthletePackageResource;
use App\Models\AthletePackage;
use App\Services\AuditLogger;
use App\Services\PackageSeller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AthletePackageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AthletePackage::class);
        AthletePackage::expireDue();

        $filters = $request->validate([
            'athlete_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ]);

        $packages = AthletePackage::query()
            ->with(['plan', 'athlete'])
            ->when($filters['athlete_id'] ?? null, fn ($query, $id) => $query->where('athlete_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('purchased_at')
            ->paginate(20);

        return AthletePackageResource::collection($packages);
    }

    public function store(SellPackageRequest $request, PackageSeller $seller, AuditLogger $audit): JsonResponse
    {
        $this->authorize('create', AthletePackage::class);
        $package = $seller->sell($request->validated(), $request->user());
        $audit->log('athlete_package.sold', $package, $package->athlete_id);

        return (new AthletePackageResource($package))->response()->setStatusCode(201);
    }

    public function cancel(AthletePackage $athletePackage, AuditLogger $audit): AthletePackageResource
    {
        $this->authorize('cancel', $athletePackage);
        $athletePackage->status = PackageStatus::Cancelled;
        $athletePackage->save();
        $audit->log('athlete_package.cancelled', $athletePackage, $athletePackage->athlete_id);

        return new AthletePackageResource($athletePackage->load(['plan', 'athlete']));
    }
}
