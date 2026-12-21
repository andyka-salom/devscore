<?php

declare(strict_types=1);

namespace App\Http\Resources\Security;

use App\Enums\SecurityActivityStatus;
use App\Http\Resources\EnumOption;
use App\Models\SecurityActivity;
use App\Services\Security\EvidenceStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Relasi project, assignee, canceller wajib di-eager load.
 *
 * @mixin SecurityActivity
 */
final class SecurityActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $scheduled = $this->status === SecurityActivityStatus::Scheduled;

        return [
            'id' => $this->id,
            'type' => EnumOption::of($this->type),
            'title' => $this->title,
            'description' => $this->description,
            'status' => EnumOption::of($this->status),
            'project' => $this->project === null ? null : ['code' => $this->project->code, 'name' => $this->project->name],
            'assignee' => $this->assignee->name,
            'due_date' => $this->due_date->toDateString(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'result' => $this->result,
            'on_time' => $this->status === SecurityActivityStatus::Done ? $this->isDoneOnTime() : null,
            'overdue' => $scheduled && $this->due_date->copy()->endOfDay()->isPast(),
            'cancelled_by' => $this->canceller?->name,
            'cancel_reason' => $this->cancel_reason,
            'evidence' => app(EvidenceStore::class)->links($this->evidence_paths, 'security.evidence.activities', $this->id),
            'can' => [
                'complete' => $scheduled && $user?->can('complete', $this->resource) === true,
                'cancel' => $scheduled && $user?->can('cancel', $this->resource) === true,
            ],
        ];
    }
}
