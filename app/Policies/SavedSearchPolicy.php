<?php

namespace App\Policies;

use App\Models\SavedSearch;
use App\Models\User;

/**
 * FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik
 */
class SavedSearchPolicy
{
    /**
     * Only freelancers may view their saved searches list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isFreelancer();
    }

    /**
     * Only freelancers may create saved searches.
     */
    public function create(User $user): bool
    {
        return $user->isFreelancer();
    }

    /**
     * Only the owning freelancer may view a saved search.
     */
    public function view(User $user, SavedSearch $savedSearch): bool
    {
        return $user->isFreelancer() && $user->id === $savedSearch->user_id;
    }

    /**
     * Only the owning freelancer may update or toggle a saved search.
     */
    public function update(User $user, SavedSearch $savedSearch): bool
    {
        return $user->isFreelancer() && $user->id === $savedSearch->user_id;
    }

    /**
     * Only the owning freelancer may delete a saved search.
     */
    public function delete(User $user, SavedSearch $savedSearch): bool
    {
        return $user->isFreelancer() && $user->id === $savedSearch->user_id;
    }
}
