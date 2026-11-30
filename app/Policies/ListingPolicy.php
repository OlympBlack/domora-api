<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Listing $listing): bool
    {
        return $listing->user_id === $user->id || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->canPublish();
    }

    public function update(User $user, Listing $listing): bool
    {
        return $listing->user_id === $user->id || $user->isAdmin();
    }

    public function delete(User $user, Listing $listing): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $listing->user_id === $user->id
            && in_array($listing->status, ['draft', 'pending', 'needs_correction', 'rejected', 'expired'], true);
    }

    public function updateStatus(User $user, Listing $listing): bool
    {
        return $listing->user_id === $user->id || $user->isAdmin();
    }
}
