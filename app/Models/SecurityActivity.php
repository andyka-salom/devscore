<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SecurityActivityStatus;
use App\Enums\SecurityActivityType;
use Database\Factories\SecurityActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Aktivitas rutin Cyber Security terjadwal (work log, Pedoman BAB 05).
 * Status, penyelesaian, dan pembatalan hanya berubah lewat action di App\Actions\Security\Activities.
 *
 * @property int $id
 * @property SecurityActivityType $type
 * @property SecurityActivityStatus $status
 * @property int|null $project_id
 * @property int $assignee_id
 * @property int $created_by
 * @property Carbon $due_date
 * @property Carbon|null $completed_at
 * @property list<string>|null $evidence_paths
 */
#[Fillable(['type', 'title', 'description', 'project_id', 'assignee_id', 'created_by', 'due_date'])]
class SecurityActivity extends Model
{
    /** @use HasFactory<SecurityActivityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SecurityActivityType::class,
            'status' => SecurityActivityStatus::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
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
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** Selesai paling lambat pada tanggal jatuh tempo. */
    public function isDoneOnTime(): bool
    {
        return $this->status === SecurityActivityStatus::Done
            && $this->completed_at !== null
            && $this->completed_at->lessThanOrEqualTo($this->due_date->copy()->endOfDay());
    }
}
