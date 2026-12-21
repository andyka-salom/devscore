<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\SecurityFindingStatus;
use App\Enums\SecuritySeverity;
use Database\Factories\SecurityFindingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Temuan kerentanan dari Cyber Security. Status, review, item, dan retest hanya berubah lewat
 * action di App\Actions\Security\Findings (tidak fillable).
 *
 * @property int $id
 * @property int $project_id
 * @property int $reported_by
 * @property SecuritySeverity $severity
 * @property SecurityFindingStatus $status
 * @property list<string>|null $evidence_paths
 * @property Carbon $found_at
 * @property Carbon $fix_due_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $closed_at
 * @property int|null $item_id
 * @property int $retest_count
 */
#[Fillable([
    'project_id', 'reported_by', 'title', 'system', 'severity', 'description', 'business_impact',
    'steps_to_reproduce', 'recommendation', 'evidence_paths', 'found_at', 'fix_due_at',
])]
class SecurityFinding extends Model
{
    /** @use HasFactory<SecurityFindingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => SecuritySeverity::class,
            'status' => SecurityFindingStatus::class,
            'evidence_paths' => 'array',
            'found_at' => 'datetime',
            'fix_due_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'closed_at' => 'datetime',
            'retest_count' => 'integer',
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
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Item bug perbaikan yang sedang berjalan (retest gagal membuat item lanjutan).
     *
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return HasMany<SecurityFindingRetest, $this>
     */
    public function retests(): HasMany
    {
        return $this->hasMany(SecurityFindingRetest::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Perbaikan siap di-retest: item bug sudah disetujui Manager (done). Membutuhkan relasi item.
     */
    public function isReadyForRetest(): bool
    {
        return $this->status === SecurityFindingStatus::InProgress
            && $this->item !== null
            && $this->item->status === ItemStatus::Done;
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->fix_due_at->isPast();
    }
}
