<?php

namespace App\Policies;

use App\Models\MaterialMatch;
use App\Models\User;

class MaterialMatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isBusinessUser($user);
    }

    public function generate(User $user): bool
    {
        return $this->isBusinessUser($user);
    }

    public function view(User $user, MaterialMatch $materialMatch): bool
    {
        return $this->isParticipant($user, $materialMatch);
    }

    public function decide(User $user, MaterialMatch $materialMatch): bool
    {
        return $this->isParticipant($user, $materialMatch);
    }

    public function feedback(User $user, MaterialMatch $materialMatch): bool
    {
        return $this->isParticipant($user, $materialMatch);
    }

    private function isBusinessUser(User $user): bool
    {
        return $user->hasRole('business') && $user->businessProfile !== null;
    }

    private function isParticipant(User $user, MaterialMatch $materialMatch): bool
    {
        if (! $this->isBusinessUser($user)) {
            return false;
        }

        $profileId = (int) $user->businessProfile->id;
        $materialMatch->loadMissing(['materialListing', 'materialRequirement']);

        return (int) $materialMatch->materialListing?->business_profile_id === $profileId
            || (int) $materialMatch->materialRequirement?->business_profile_id === $profileId;
    }
}
