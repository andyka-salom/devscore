<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Project;
use App\Models\SecurityReview;
use App\Models\User;

/**
 * Security clearance release (SOP-CS-001): IT Dev mengajukan, Cyber Security memberi rekomendasi.
 */
final class SecurityReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, SecurityReview $review): bool
    {
        return $user->is_active
            && ($user->seesAllProjects()
                || $review->requested_by === $user->id
                || $user->projects()->whereKey($review->project_id)->exists());
    }

    public function create(User $user, ?Project $project = null): bool
    {
        if (! $user->is_active || ! $user->hasAnyRole(Role::Programmer, Role::Qa, Role::Manager, Role::Cyber)) {
            return false;
        }

        return $project === null || $user->seesAllProjects() || $project->hasMember($user);
    }

    public function decide(User $user, SecurityReview $review): bool
    {
        return $user->is_active && $user->hasRole(Role::Cyber);
    }

    public function cancel(User $user, SecurityReview $review): bool
    {
        return $user->is_active && ($user->hasRole(Role::Manager) || $review->requested_by === $user->id);
    }
}
