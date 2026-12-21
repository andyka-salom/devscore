<?php

declare(strict_types=1);

namespace App\Http\Resources\Security;

use App\Http\Resources\EnumOption;
use App\Models\SecurityIncident;
use App\Models\SecurityIncidentUpdate;
use App\Services\Security\EvidenceStore;
use App\Services\Security\SecuritySla;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Relasi project & reporter wajib di-eager load; `updates.user` untuk detail.
 *
 * @mixin SecurityIncident
 */
final class SecurityIncidentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sla = app(SecuritySla::class);
        $evidence = app(EvidenceStore::class);
        $next = $this->status->next();
        $respondedAt = $this->escalated_at;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'severity' => EnumOption::of($this->severity),
            'status' => EnumOption::of($this->status),
            'project' => $this->project === null ? null : ['code' => $this->project->code, 'name' => $this->project->name],
            'reporter' => $this->reporter->name,
            'source' => $this->source,
            'affected_systems' => $this->affected_systems,
            'description' => $this->description,
            'impact' => $this->impact,
            'root_cause' => $this->root_cause,
            'prevention' => $this->prevention,
            'detected_at' => $this->detected_at->toIso8601String(),
            'escalated_at' => $this->escalated_at?->toIso8601String(),
            'contained_at' => $this->contained_at?->toIso8601String(),
            'recovered_at' => $this->recovered_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'response' => [
                'hours' => $respondedAt === null ? null : round($sla->workingHours($this->detected_at, $respondedAt), 1),
                'limit_hours' => $sla->responseLimitHours($this->severity),
                'state' => $sla->responseState($this->severity, $this->detected_at, $respondedAt),
            ],
            'evidence' => $evidence->links($this->evidence_paths, 'security.evidence.incidents', $this->id),
            'updates' => $this->whenLoaded('updates', fn (): array => $this->updates
                ->map(fn (SecurityIncidentUpdate $update): array => [
                    'id' => $update->id,
                    'status' => EnumOption::of($update->status),
                    'note' => $update->note,
                    'user' => $update->user->name,
                    'created_at' => $update->created_at?->toIso8601String(),
                    'evidence' => $evidence->links($update->evidence_paths, 'security.evidence.incident-updates', $update->id),
                ])
                ->all()),
            'next' => $next === null ? null : ['value' => $next->value, 'label' => $next->actionLabel(), 'requires_postmortem' => $next->value === 'closed'],
            'can' => ['advance' => $next !== null && $request->user()?->can('advance', $this->resource) === true],
        ];
    }
}
