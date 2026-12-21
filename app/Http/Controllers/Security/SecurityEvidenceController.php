<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Models\SecurityActivity;
use App\Models\SecurityFinding;
use App\Models\SecurityFindingRetest;
use App\Models\SecurityIncident;
use App\Models\SecurityIncidentUpdate;
use App\Models\SecurityReview;
use App\Services\Security\EvidenceStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengunduh evidence dari disk privat setelah otorisasi terhadap entitas pemiliknya.
 */
final class SecurityEvidenceController extends Controller
{
    public function __construct(private readonly EvidenceStore $evidence) {}

    public function finding(int $id, int $index): StreamedResponse
    {
        $finding = SecurityFinding::query()->findOrFail($id);
        $this->authorize('view', $finding);

        return $this->evidence->download($finding->evidence_paths, $index);
    }

    public function retest(int $id, int $index): StreamedResponse
    {
        $retest = SecurityFindingRetest::query()->with('finding')->findOrFail($id);
        $this->authorize('view', $retest->finding);

        return $this->evidence->download($retest->evidence_paths, $index);
    }

    public function incident(int $id, int $index): StreamedResponse
    {
        $incident = SecurityIncident::query()->findOrFail($id);
        $this->authorize('view', $incident);

        return $this->evidence->download($incident->evidence_paths, $index);
    }

    public function incidentUpdate(int $id, int $index): StreamedResponse
    {
        $update = SecurityIncidentUpdate::query()->findOrFail($id);
        $this->authorize('view', SecurityIncident::query()->findOrFail($update->security_incident_id));

        return $this->evidence->download($update->evidence_paths, $index);
    }

    public function review(int $id, int $index): StreamedResponse
    {
        $review = SecurityReview::query()->findOrFail($id);
        $this->authorize('view', $review);

        return $this->evidence->download($review->evidence_paths, $index);
    }

    public function activity(int $id, int $index): StreamedResponse
    {
        $activity = SecurityActivity::query()->findOrFail($id);
        $this->authorize('view', $activity);

        return $this->evidence->download($activity->evidence_paths, $index);
    }
}
