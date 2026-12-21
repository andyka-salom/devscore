<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;

final class BugReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(Role::Programmer, Role::Qa, Role::Designer, Role::Cyber, Role::Manager, Role::Chief);
    }

    /** Manager & Chief melihat semua temuan; peran lain hanya miliknya sendiri (sama seperti daftar). */
    public function view(User $user, BugReport $report): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return $user->hasAnyRole(Role::Manager, Role::Chief) || $report->reported_by === $user->id;
    }

    /**
     * Programmer, QA, UI/UX Designer, Cyber Security, dan Manager boleh melaporkan untuk project yang diikuti
     * (Manager & Cyber Security: semua project).
     */
    public function create(User $user, ?Project $project = null): bool
    {
        if (! $user->is_active || ! $user->hasAnyRole(Role::Programmer, Role::Qa, Role::Designer, Role::Cyber, Role::Manager)) {
            return false;
        }

        return $project === null || $user->hasAnyRole(Role::Manager, Role::Cyber) || $project->hasMember($user);
    }

    public function viewReviewQueue(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::Manager);
    }

    /** Review tahap pertama (Manager): setujui, tolak, atau teruskan ke Chief. */
    public function review(User $user, BugReport $report): bool
    {
        return $this->viewReviewQueue($user);
    }

    public function escalate(User $user, BugReport $report): bool
    {
        return $this->viewReviewQueue($user);
    }

    public function viewNeedApproval(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::Chief);
    }

    /** Keputusan akhir (Chief) untuk temuan yang diteruskan Manager. */
    public function chiefReview(User $user, BugReport $report): bool
    {
        return $this->viewNeedApproval($user);
    }
}
