<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SecurityIncidentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat tahap penanganan insiden (append-only).
 *
 * @property int $security_incident_id
 * @property SecurityIncidentStatus $status
 * @property list<string>|null $evidence_paths
 */
#[Fillable(['security_incident_id', 'user_id', 'status', 'note', 'evidence_paths'])]
class SecurityIncidentUpdate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SecurityIncidentStatus::class,
            'evidence_paths' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
