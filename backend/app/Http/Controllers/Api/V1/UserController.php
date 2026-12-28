<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\PractitionerProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        return UserResource::collection(
            User::query()->with('practitionerProfile')->orderBy('name')->paginate(30),
        );
    }

    public function store(UserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);
        $user = DB::transaction(fn () => $this->persist(new User, $request));

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $this->authorize('update', $user);
        if ($request->user()->id === $user->id && $request->has('is_active') && ! $request->boolean('is_active')) {
            throw ValidationException::withMessages([
                'is_active' => 'Vous ne pouvez pas désactiver votre propre compte.',
            ]);
        }

        return new UserResource(DB::transaction(fn () => $this->persist($user, $request)));
    }

    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);
        $user->is_active = false;
        $user->save();
        $user->delete();

        return response()->json(['message' => 'Utilisateur archivé.']);
    }

    private function persist(User $user, UserRequest $request): User
    {
        $data = $request->validated();
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'locale' => 'fr',
            'is_active' => $data['is_active'] ?? true,
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();
        $user->syncRoles([$data['role']]);

        if ($data['role'] === 'practitioner') {
            PractitionerProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialty' => $data['specialty'],
                    'calendar_color' => $data['calendar_color'] ?? '#0f766e',
                    'is_bookable' => $data['is_bookable'] ?? true,
                ],
            );
        }

        return $user->load('practitionerProfile');
    }
}
