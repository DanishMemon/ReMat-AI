<?php

namespace App\Policies;

use App\Models\MaterialListing;
use App\Models\User;

class MaterialListingPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isBusinessUser($user);
    }

    public function view(User $user, MaterialListing $materialListing): bool
    {
        return $this->ownsListing($user, $materialListing);
    }

    public function create(User $user): bool
    {
        return $this->isBusinessUser($user);
    }

    public function update(User $user, MaterialListing $materialListing): bool
    {
        return $this->ownsListing($user, $materialListing);
    }

    public function archive(User $user, MaterialListing $materialListing): bool
    {
        return $this->ownsListing($user, $materialListing);
    }

    private function isBusinessUser(User $user): bool
    {
        return $user->hasRole('business') && $user->businessProfile !== null;
    }

    private function ownsListing(User $user, MaterialListing $materialListing): bool
    {
        return $this->isBusinessUser($user)
            && (int) $materialListing->business_profile_id === (int) $user->businessProfile->id;
    }
}
