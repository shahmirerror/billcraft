<?php

namespace App\Policies;

use App\Models\User;

/**
 * User management is owner-only. Members can neither list nor mutate users.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, User $model): bool
    {
        // Owners may delete other users, but never themselves.
        return $user->isOwner() && $user->isNot($model);
    }
}
