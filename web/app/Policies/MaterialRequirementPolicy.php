<?php

namespace App\Policies;

use App\Models\MaterialRequirement;
use App\Models\User;

class MaterialRequirementPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isBusinessUser($user);
    }

    public function view(User $user, MaterialRequirement $materialRequirement): bool
    {
        return $this->ownsRequirement($user, $materialRequirement);
    }

    public function create(User $user): bool
    {
        return $this->isBusinessUser($user);
    }

    public function update(User $user, MaterialRequirement $materialRequirement): bool
    {
        return $this->ownsRequirement($user, $materialRequirement);
    }

    public function cancel(User $user, MaterialRequirement $materialRequirement): bool
    {
        return $this->ownsRequirement($user, $materialRequirement);
    }

    private function isBusinessUser(User $user): bool
    {
        return $user->hasRole('business') && $user->businessProfile !== null;
    }

    private function ownsRequirement(User $user, MaterialRequirement $materialRequirement): bool
    {
        return $this->isBusinessUser($user)
            && (int) $materialRequirement->business_profile_id === (int) $user->businessProfile->id;
    }
}
