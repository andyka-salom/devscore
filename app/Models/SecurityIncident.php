<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SecurityIncidentStatus;
use App\Enums\SecuritySeverity;
use Database\Factories\SecurityIncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Insiden keamanan (SOP-CS-004). Status & timestamp tahap hanya berubah lewat AdvanceSecurityIncident.
 *
 * @property int $id
 * @property int|null $project_id
 * @property int $reported_by
 * @property SecuritySeverity $severity
 * @property SecurityIncidentStatus $status
 * @property list<string>|null $evidence_paths
 * @property Carbon $detected_at
 * @property Carbon|null $escalated_at
 * @property Carbon|null $contained_at
 * @property Carbon|null $recovered_at
 * @property Carbon|null $closed_at
 */
#[Fillable([
    'project_id', 'reported_by', 'title', 'severity', 'source', 'affected_systems', 'description', 'impact',
    'detected_at', 'evidence_paths',
])]
class SecurityIncident extends Model
{
    /** @use HasFactory<SecurityIncidentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => SecuritySeverity::class,
            'status' => SecurityIncidentStatus::class,
            'evidence_paths' => 'array',
            'detected_at' => 'datetime',
            'escalated_at' => 'datetime',
            'contained_at' => 'datetime',
            'recovered_at' => 'datetime',
            'closed_at' => 'datetime',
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
     * @return HasMany<SecurityIncidentUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(SecurityIncidentUpdate::class)->orderBy('created_at')->orderBy('id');
    }
}
