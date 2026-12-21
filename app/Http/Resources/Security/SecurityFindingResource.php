<?php

declare(strict_types=1);

namespace App\Http\Resources\Security;

use App\Http\Resources\EnumOption;
use App\Models\SecurityFinding;
use App\Models\SecurityFindingRetest;
use App\Services\Security\EvidenceStore;
use App\Services\Security\SecuritySla;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Relasi project, reporter, reviewer, item.project wajib di-eager load; `retests.retester` untuk detail.
 *
 * @mixin SecurityFinding
 */
final class SecurityFindingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sla = app(SecuritySla::class);
        $evidence = app(EvidenceStore::class);
        $user = $request->user();
        $reportedAt = $this->created_at ?? now();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'system' => $this->system,
            'severity' => EnumOption::of($this->severity),
            'status' => EnumOption::of($this->status),
            'project' => ['id' => $this->project->id, 'code' => $this->project->code, 'name' => $this->project->name],
            'reporter' => $this->reporter->name,
            'description' => $this->description,
            'business_impact' => $this->business_impact,
            'steps_to_reproduce' => $this->steps_to_reproduce,
            'recommendation' => $this->recommendation,
            'blocker' => $this->blocker,
            'found_at' => $this->found_at->toIso8601String(),
            'reported_at' => $reportedAt->toIso8601String(),
            'response' => [
                'hours' => round($sla->workingHours($this->found_at, $reportedAt), 1),
                'limit_hours' => $sla->responseLimitHours($this->severity),
                'state' => $sla->responseState($this->severity, $this->found_at, $reportedAt),
            ],
            'fix_due_at' => $this->fix_due_at->toIso8601String(),
            'overdue' => $this->isOverdue(),
            'reviewer' => $this->reviewer?->name,
            'review_note' => $this->review_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'item' => $this->item === null ? null : [
                'code' => $this->item->code,
                'url' => route('items.show', $this->item),
                'status' => EnumOption::of($this->item->status),
            ],
            'ready_for_retest' => $this->isReadyForRetest(),
            'retest_count' => $this->retest_count,
            'closed_at' => $this->closed_at?->toIso8601String(),
            'evidence' => $evidence->links($this->evidence_paths, 'security.evidence.findings', $this->id),
            'retests' => $this->whenLoaded('retests', fn (): array => $this->retests
                ->map(fn (SecurityFindingRetest $retest): array => [
                    'id' => $retest->id,
                    'result' => EnumOption::of($retest->result),
                    'notes' => $retest->notes,
                    'retester' => $retest->retester->name,
                    'ready_at' => $retest->ready_at?->toIso8601String(),
                    'created_at' => $retest->created_at?->toIso8601String(),
                    'on_time' => $retest->ready_at === null || $retest->created_at === null
                        ? null
                        : $sla->retestState($retest->ready_at, $retest->created_at) === SecuritySla::ON_TIME,
                    'evidence' => $evidence->links($retest->evidence_paths, 'security.evidence.retests', $retest->id),
                ])
                ->all()),
            'can' => [
                'review' => $this->status->value === 'pending' && $user?->can('review', $this->resource) === true,
                'retest' => $this->isReadyForRetest() && $user?->can('retest', $this->resource) === true,
                'update_blocker' => $this->status->isOpen() && $user?->can('updateBlocker', $this->resource) === true,
            ],
        ];
    }
}
