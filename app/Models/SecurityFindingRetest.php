<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RetestResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Hasil retest temuan (append-only).
 *
 * @property int $security_finding_id
 * @property int|null $item_id
 * @property RetestResult $result
 * @property list<string>|null $evidence_paths
 * @property Carbon|null $ready_at waktu perbaikan siap (item bug masuk done)
 */
#[Fillable(['security_finding_id', 'item_id', 'retested_by', 'result', 'notes', 'evidence_paths', 'ready_at'])]
class SecurityFindingRetest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => RetestResult::class,
            'evidence_paths' => 'array',
            'ready_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SecurityFinding, $this>
     */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(SecurityFinding::class, 'security_finding_id');
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function retester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retested_by');
    }
}
