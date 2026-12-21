<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\SecurityActivity;
use App\Models\User;

/**
 * Aktivitas rutin Cyber Security. Pembatalan (N/A) hanya oleh Manager: Pedoman BAB 03 mewajibkan
 * N/A disetujui manager, sehingga aktivitas wajib tidak bisa dihilangkan dari penilaian sepihak.
 */
final class SecurityActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Cyber, Role::Manager, Role::Chief);
    }

    public function view(User $user, SecurityActivity $activity): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Cyber, Role::Manager);
    }

    public function complete(User $user, SecurityActivity $activity): bool
    {
        return $user->is_active && $user->hasRole(Role::Cyber);
    }

    public function cancel(User $user, SecurityActivity $activity): bool
    {
        return $user->is_active && $user->hasRole(Role::Manager);
    }
}
