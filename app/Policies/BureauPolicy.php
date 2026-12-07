<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Bureau;
use App\Models\User;
use App\Support\Roles;

/**
 * Pengelolaan Master Biro dan Akun Biro dapat dilakukan oleh Staf maupun Direksi.
 */
class BureauPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageBureaus($user);
    }

    public function view(User $user, Bureau $bureau): bool
    {
        return $this->canManageBureaus($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageBureaus($user);
    }

    public function update(User $user, Bureau $bureau): bool
    {
        return $this->canManageBureaus($user);
    }

    public function delete(User $user, Bureau $bureau): bool
    {
        return $this->canManageBureaus($user);
    }

    private function canManageBureaus(User $user): bool
    {
        return $user->hasAnyRole(Roles::internal());
    }
}
