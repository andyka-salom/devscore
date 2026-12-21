<?php

declare(strict_types=1);

namespace App\Actions\Security\Activities;

use App\Enums\Role;
use App\Enums\SecurityActivityStatus;
use App\Models\SecurityActivity;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menjadwalkan aktivitas rutin. Penanggung jawab harus Cyber Security aktif;
 * bila dibuat oleh Cyber Security tanpa penanggung jawab, dirinya sendiri.
 */
final class ScheduleSecurityActivity
{
    /**
     * @param  array{type: string, title: string, description?: string|null, project_id?: int|null, assignee_id?: int|null, due_date: string}  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $creator, array $data): SecurityActivity
    {
        Gate::forUser($creator)->authorize('create', SecurityActivity::class);

        $assigneeId = $data['assignee_id'] ?? ($creator->hasRole(Role::Cyber) ? $creator->id : null);
        $assignee = $assigneeId === null ? null : User::query()->find($assigneeId);

        if ($assignee === null || ! $assignee->is_active || ! $assignee->hasRole(Role::Cyber)) {
            throw ValidationException::withMessages(['assignee_id' => 'Pilih penanggung jawab Cyber Security yang aktif.']);
        }

        $activity = new SecurityActivity([
            ...$data,
            'assignee_id' => $assignee->id,
            'created_by' => $creator->id,
        ]);
        $activity->status = SecurityActivityStatus::Scheduled;
        $activity->save();

        return $activity;
    }
}
