<?php

namespace App\Policies;

use App\Models\AthletePackage;
use App\Models\User;

class AthletePackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('athlete_packages.view');
    }

    public function view(User $user, AthletePackage $athletePackage): bool
    {
        return $user->can('athlete_packages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('athlete_packages.sell');
    }

    public function cancel(User $user, AthletePackage $athletePackage): bool
    {
        return $user->can('athlete_packages.cancel');
    }
}
