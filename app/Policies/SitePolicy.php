<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    /**
     * Determine if the user can view the site.
     */
    public function view(User $user, Site $site): bool
    {
        return $user->id === $site->owner_user_id;
    }

    /**
     * Determine if the user can update the site.
     */
    public function update(User $user, Site $site): bool
    {
        return $user->id === $site->owner_user_id;
    }

    /**
     * Determine if the user can delete the site.
     */
    public function delete(User $user, Site $site): bool
    {
        return $user->id === $site->owner_user_id;
    }
}