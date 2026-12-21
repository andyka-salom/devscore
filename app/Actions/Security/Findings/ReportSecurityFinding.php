<?php

declare(strict_types=1);

namespace App\Actions\Security\Findings;

use App\Enums\SecurityFindingStatus;
use App\Enums\SecuritySeverity;
use App\Models\Project;
use App\Models\SecurityFinding;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use App\Services\Security\SecuritySla;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Mencatat temuan kerentanan beserta evidence & rekomendasi. Waktu lapor (created_at) adalah waktu
 * eskalasi ke Manager; selisihnya dengan found_at dinilai terhadap SLA respons.
 */
final class ReportSecurityFinding
{
    public function __construct(
        private readonly SecuritySla $sla,
        private readonly EvidenceStore $evidence,
    ) {}

    /**
     * @param  array{title: string, system?: string|null, severity: string, description?: string|null, business_impact?: string|null, steps_to_reproduce?: string|null, recommendation: string, found_at?: string|null}  $data
     * @param  list<UploadedFile>  $files
     *
     * @throws AuthorizationException
     */
    public function handle(Project $project, User $reporter, array $data, array $files = []): SecurityFinding
    {
        Gate::forUser($reporter)->authorize('create', [SecurityFinding::class, $project]);

        $severity = SecuritySeverity::from($data['severity']);
        $foundAt = filled($data['found_at'] ?? null) ? CarbonImmutable::parse($data['found_at']) : CarbonImmutable::now();

        $finding = new SecurityFinding([
            ...$data,
            'project_id' => $project->id,
            'reported_by' => $reporter->id,
            'severity' => $severity,
            'found_at' => $foundAt,
            'fix_due_at' => $this->sla->fixDueAt($severity, $foundAt),
            'evidence_paths' => $this->evidence->store($files, 'findings'),
        ]);
        $finding->status = SecurityFindingStatus::Pending;
        $finding->save();

        return $finding;
    }
}
