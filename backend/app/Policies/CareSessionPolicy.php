<?php

namespace App\Policies;

use App\Models\CareSession;
use App\Models\User;

class CareSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('care_sessions.view');
    }

    public function view(User $user, CareSession $careSession): bool
    {
        return $user->can('care_sessions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('care_sessions.create');
    }

    public function update(User $user, CareSession $careSession): bool
    {
        return $user->can('care_sessions.update');
    }

    public function delete(User $user, CareSession $careSession): bool
    {
        if (! $user->can('care_sessions.delete')) {
            return false;
        }

        if ($user->can('care_sessions.delete_any')) {
            return true;
        }

        return $careSession->practitioner_id === $user->id;
    }
}
