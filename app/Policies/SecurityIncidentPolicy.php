<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\SecurityIncident;
use App\Models\User;

/**
 * Cyber Security mengoordinasikan insiden (SOP-CS-004); Manager & Chief memantau.
 */
final class SecurityIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Cyber, Role::Manager, Role::Chief);
    }

    public function view(User $user, SecurityIncident $incident): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::Cyber);
    }

    public function advance(User $user, SecurityIncident $incident): bool
    {
        return $user->is_active && $user->hasRole(Role::Cyber);
    }
}
