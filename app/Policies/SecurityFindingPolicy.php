<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Project;
use App\Models\SecurityFinding;
use App\Models\User;

/**
 * Temuan kerentanan bisa memuat detail eksploitasi, sehingga hanya Cyber Security, Manager, dan Chief
 * yang melihatnya. Programmer menerima perbaikan lewat item bug yang dibuat saat disetujui.
 */
final class SecurityFindingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Cyber, Role::Manager, Role::Chief);
    }

    public function view(User $user, SecurityFinding $finding): bool
    {
        return $this->viewAny($user);
    }

    /** Cyber Security mencatat temuan di project mana pun. */
    public function create(User $user, ?Project $project = null): bool
    {
        return $user->is_active && $user->hasRole(Role::Cyber);
    }

    /** Manager menyetujui (menjadi item bug) atau menolak temuan (false positive / risiko diterima). */
    public function review(User $user, SecurityFinding $finding): bool
    {
        return $user->is_active && $user->hasRole(Role::Manager);
    }

    public function viewReviewQueue(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::Manager);
    }

    public function retest(User $user, SecurityFinding $finding): bool
    {
        return $user->is_active && $user->hasRole(Role::Cyber);
    }

    public function updateBlocker(User $user, SecurityFinding $finding): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Cyber, Role::Manager);
    }
}
