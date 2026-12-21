<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SecurityReviewStatus;
use Database\Factories\SecurityReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Permintaan security clearance untuk sebuah release (SOP-CS-001).
 * Status, reviewer, dan keputusan hanya berubah lewat action di App\Actions\Security\Reviews.
 *
 * @property int $id
 * @property int $project_id
 * @property int $requested_by
 * @property int|null $reviewer_id
 * @property Carbon $go_live_date
 * @property bool $is_risky
 * @property SecurityReviewStatus $status
 * @property Carbon|null $decided_at
 * @property list<string>|null $evidence_paths
 */
#[Fillable(['project_id', 'requested_by', 'title', 'scope', 'go_live_date', 'is_risky'])]
class SecurityReview extends Model
{
    /** @use HasFactory<SecurityReviewFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'go_live_date' => 'date',
            'is_risky' => 'boolean',
            'status' => SecurityReviewStatus::class,
            'decided_at' => 'datetime',
            'evidence_paths' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function isRequested(): bool
    {
        return $this->status === SecurityReviewStatus::Requested;
    }
}
