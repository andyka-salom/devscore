<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\FeatureRequest;
use App\Models\Project;
use App\Models\User;

final class FeatureRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Programmer, Role::Qa, Role::Designer, Role::Manager, Role::Chief);
    }

    /** Manager & Chief melihat semua permintaan; peran lain hanya miliknya sendiri (sama seperti daftar). */
    public function view(User $user, FeatureRequest $request): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return $user->hasAnyRole(Role::Manager, Role::Chief) || $request->requested_by === $user->id;
    }

    /**
     * Programmer, QA, UI/UX Designer, dan Manager boleh mengajukan untuk project yang diikuti (Manager: semua project).
     */
    public function create(User $user, ?Project $project = null): bool
    {
        if (! $user->is_active || ! $user->hasAnyRole(Role::Programmer, Role::Qa, Role::Designer, Role::Manager)) {
            return false;
        }

        return $project === null || $user->hasRole(Role::Manager) || $project->hasMember($user);
    }

    public function viewReviewQueue(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::Manager);
    }

    /** Review tahap pertama (Manager): setujui, tolak, atau teruskan ke Chief. */
    public function review(User $user, FeatureRequest $request): bool
    {
        return $this->viewReviewQueue($user);
    }

    public function escalate(User $user, FeatureRequest $request): bool
    {
        return $this->viewReviewQueue($user);
    }

    public function viewNeedApproval(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::Chief);
    }

    /** Keputusan akhir (Chief) untuk permintaan yang diteruskan Manager. */
    public function chiefReview(User $user, FeatureRequest $request): bool
    {
        return $this->viewNeedApproval($user);
    }
}
