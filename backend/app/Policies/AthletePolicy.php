<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\User;

class AthletePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('athletes.view');
    }

    public function view(User $user, Athlete $athlete): bool
    {
        return $user->can('athletes.view');
    }

    public function create(User $user): bool
    {
        return $user->can('athletes.create');
    }

    public function update(User $user, Athlete $athlete): bool
    {
        return $user->can('athletes.update');
    }

    public function delete(User $user, Athlete $athlete): bool
    {
        return $user->can('athletes.delete');
    }

    public function export(User $user, Athlete $athlete): bool
    {
        return $user->can('athletes.export');
    }
}
