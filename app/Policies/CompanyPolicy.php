<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/**
 * Company settings are readable by any authenticated user but editable
 * only by an owner.
 */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Company $company): bool
    {
        return true;
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isOwner();
    }
}
