<?php

declare(strict_types=1);

namespace App\Http\Resources\Security;

use App\Http\Resources\EnumOption;
use App\Models\SecurityReview;
use App\Services\Security\EvidenceStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Relasi project, requester, reviewer wajib di-eager load.
 *
 * @mixin SecurityReview
 */
final class SecurityReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $deadline = $this->go_live_date->copy()->endOfDay();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'scope' => $this->scope,
            'go_live_date' => $this->go_live_date->toDateString(),
            'is_risky' => $this->is_risky,
            'status' => EnumOption::of($this->status),
            'project' => ['code' => $this->project->code, 'name' => $this->project->name],
            'requester' => $this->requester->name,
            'reviewer' => $this->reviewer?->name,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
            'cancel_reason' => $this->cancel_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            // Dinilai sebelum go-live (KPI Application Security).
            'on_time' => $this->decided_at === null ? null : $this->decided_at->lessThanOrEqualTo($deadline),
            'overdue' => $this->isRequested() && $deadline->isPast(),
            'evidence' => app(EvidenceStore::class)->links($this->evidence_paths, 'security.evidence.reviews', $this->id),
            'can' => [
                'decide' => $this->isRequested() && $user?->can('decide', $this->resource) === true,
                'cancel' => $this->isRequested() && $user?->can('cancel', $this->resource) === true,
            ],
        ];
    }
}
