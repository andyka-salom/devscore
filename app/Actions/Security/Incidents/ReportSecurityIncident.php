<?php

declare(strict_types=1);

namespace App\Actions\Security\Incidents;

use App\Enums\SecurityIncidentStatus;
use App\Models\SecurityIncident;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Tahap 1 SOP-CS-004 (Detection): catat waktu dan sumber insiden.
 */
final class ReportSecurityIncident
{
    public function __construct(private readonly EvidenceStore $evidence) {}

    /**
     * @param  array{project_id?: int|null, title: string, severity: string, source?: string|null, affected_systems?: string|null, description: string, impact?: string|null, detected_at?: string|null}  $data
     * @param  list<UploadedFile>  $files
     *
     * @throws AuthorizationException
     */
    public function handle(User $reporter, array $data, array $files = []): SecurityIncident
    {
        Gate::forUser($reporter)->authorize('create', SecurityIncident::class);

        return DB::transaction(function () use ($reporter, $data, $files): SecurityIncident {
            $incident = new SecurityIncident([
                ...$data,
                'reported_by' => $reporter->id,
                'detected_at' => filled($data['detected_at'] ?? null)
                    ? CarbonImmutable::parse($data['detected_at'])
                    : CarbonImmutable::now(),
                'evidence_paths' => $this->evidence->store($files, 'incidents'),
            ]);
            $incident->status = SecurityIncidentStatus::Detected;
            $incident->save();

            $incident->updates()->create([
                'user_id' => $reporter->id,
                'status' => SecurityIncidentStatus::Detected,
                'note' => 'Insiden dicatat.',
            ]);

            return $incident;
        });
    }
}
