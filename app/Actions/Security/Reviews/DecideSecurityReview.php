<?php

declare(strict_types=1);

namespace App\Actions\Security\Reviews;

use App\Enums\SecurityReviewStatus;
use App\Models\SecurityReview;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Rekomendasi Cyber Security atas release: clear, clear dengan syarat, atau blocker go-live.
 * Keputusan release tetap di IT Management.
 */
final class DecideSecurityReview
{
    public function __construct(private readonly EvidenceStore $evidence) {}

    /**
     * @param  list<UploadedFile>  $files  security test report
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityReview $review, User $reviewer, SecurityReviewStatus $decision, ?string $note, array $files = []): SecurityReview
    {
        Gate::forUser($reviewer)->authorize('decide', $review);

        if (! in_array($decision, SecurityReviewStatus::decisions(), true)) {
            throw ValidationException::withMessages(['decision' => 'Keputusan tidak valid.']);
        }

        $note = filled($note) ? trim((string) $note) : null;
        if ($note === null && $decision !== SecurityReviewStatus::Cleared) {
            throw ValidationException::withMessages(['note' => 'Jelaskan syarat atau blocker go-live.']);
        }

        return DB::transaction(function () use ($review, $reviewer, $decision, $note, $files): SecurityReview {
            $locked = SecurityReview::query()->lockForUpdate()->findOrFail($review->getKey());

            if (! $locked->isRequested()) {
                throw ValidationException::withMessages(['review' => 'Permintaan clearance sudah diproses.']);
            }

            $locked->status = $decision;
            $locked->reviewer_id = $reviewer->id;
            $locked->decided_at = now();
            $locked->decision_note = $note;
            $locked->evidence_paths = $this->evidence->store($files, 'reviews');
            $locked->save();

            return $locked;
        });
    }
}
