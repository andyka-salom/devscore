<?php

declare(strict_types=1);

namespace App\Actions\Security\Reviews;

use App\Enums\SecurityReviewStatus;
use App\Models\Project;
use App\Models\SecurityReview;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * IT Dev mengajukan scope release untuk security assessment sebelum go-live (SOP-CS-001).
 */
final class RequestSecurityReview
{
    /**
     * @param  array{title: string, scope?: string|null, go_live_date: string, is_risky: bool}  $data
     *
     * @throws AuthorizationException
     */
    public function handle(Project $project, User $requester, array $data): SecurityReview
    {
        Gate::forUser($requester)->authorize('create', [SecurityReview::class, $project]);

        $review = new SecurityReview([
            ...$data,
            'project_id' => $project->id,
            'requested_by' => $requester->id,
        ]);
        $review->status = SecurityReviewStatus::Requested;
        $review->save();

        return $review;
    }
}
