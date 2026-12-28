<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BusinessHourRequest;
use App\Http\Requests\PackagePlanRequest;
use App\Http\Requests\ResourceRequest;
use App\Http\Requests\ServiceRequest;
use App\Http\Requests\TechniqueRequest;
use App\Http\Resources\CatalogResource;
use App\Models\BusinessHourWindow;
use App\Models\PackagePlan;
use App\Models\Resource;
use App\Models\Service;
use App\Models\Technique;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function resources(): AnonymousResourceCollection
    {
        $this->authorize('resources.view');

        return CatalogResource::collection(Resource::query()->orderBy('sort_order')->orderBy('name')->get());
    }

    public function storeResource(ResourceRequest $request): JsonResponse
    {
        $this->authorize('resources.manage');
        $resource = Resource::query()->create($request->validated());

        return (new CatalogResource($resource))->response()->setStatusCode(201);
    }

    public function updateResource(ResourceRequest $request, Resource $resource): CatalogResource
    {
        $this->authorize('resources.manage');
        $resource->update($request->validated());

        return new CatalogResource($resource);
    }

    public function destroyResource(Resource $resource): JsonResponse
    {
        $this->authorize('resources.manage');
        $resource->delete();

        return response()->json(['message' => 'Ressource archivée.']);
    }

    public function hours(): JsonResponse
    {
        $this->authorize('appointments.view');

        return response()->json([
            'data' => BusinessHourWindow::query()->orderBy('weekday')->orderBy('opens_at')->get(['weekday', 'opens_at', 'closes_at']),
        ]);
    }

    public function updateHours(BusinessHourRequest $request): JsonResponse
    {
        $this->authorize('business_hours.manage');

        DB::transaction(function () use ($request) {
            BusinessHourWindow::query()->delete();
            foreach ($request->validated('windows') as $window) {
                BusinessHourWindow::query()->create([
                    'weekday' => $window['weekday'],
                    'opens_at' => $window['opens_at'].':00',
                    'closes_at' => $window['closes_at'].':00',
                ]);
            }
        });

        return $this->hours();
    }

    public function techniques(): AnonymousResourceCollection
    {
        $this->authorize('techniques.view');

        return CatalogResource::collection(Technique::query()->orderBy('sort_order')->orderBy('name')->get());
    }

    public function storeTechnique(TechniqueRequest $request): JsonResponse
    {
        $this->authorize('techniques.manage');

        return (new CatalogResource(Technique::query()->create($request->validated())))->response()->setStatusCode(201);
    }

    public function updateTechnique(TechniqueRequest $request, Technique $technique): CatalogResource
    {
        $this->authorize('techniques.manage');
        $technique->update($request->validated());

        return new CatalogResource($technique);
    }

    public function services(): AnonymousResourceCollection
    {
        $this->authorize('services.view');

        return CatalogResource::collection(Service::query()->orderBy('sort_order')->orderBy('name')->get());
    }

    public function storeService(ServiceRequest $request): JsonResponse
    {
        $this->authorize('services.manage');

        return (new CatalogResource(Service::query()->create($request->validated())))->response()->setStatusCode(201);
    }

    public function updateService(ServiceRequest $request, Service $service): CatalogResource
    {
        $this->authorize('services.manage');
        $service->update($request->validated());

        return new CatalogResource($service);
    }

    public function packagePlans(): AnonymousResourceCollection
    {
        $this->authorize('package_plans.view');

        return CatalogResource::collection(
            PackagePlan::query()->with('service')->orderBy('name')->get(),
        );
    }

    public function storePackagePlan(PackagePlanRequest $request): JsonResponse
    {
        $this->authorize('package_plans.manage');
        $plan = PackagePlan::query()->create($request->validated());

        return (new CatalogResource($plan->load('service')))->response()->setStatusCode(201);
    }

    public function updatePackagePlan(PackagePlanRequest $request, PackagePlan $packagePlan): CatalogResource
    {
        $this->authorize('package_plans.manage');
        $packagePlan->update($request->validated());

        return new CatalogResource($packagePlan->load('service'));
    }
}
