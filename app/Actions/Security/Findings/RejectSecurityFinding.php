<?php

declare(strict_types=1);

namespace App\Actions\Security\Findings;

use App\Enums\SecurityFindingStatus;
use App\Models\SecurityFinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Manager menolak temuan (mis. false positive, atau risiko diterima secara tertulis). Alasan wajib.
 */
final class RejectSecurityFinding
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityFinding $finding, User $reviewer, string $reason): SecurityFinding
    {
        Gate::forUser($reviewer)->authorize('review', $finding);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['note' => 'Alasan penolakan wajib diisi.']);
        }

        return DB::transaction(function () use ($finding, $reviewer, $reason): SecurityFinding {
            $locked = SecurityFinding::query()->lockForUpdate()->findOrFail($finding->getKey());

            if ($locked->status !== SecurityFindingStatus::Pending) {
                throw ValidationException::withMessages(['finding' => 'Temuan sudah diproses.']);
            }

            $locked->status = SecurityFindingStatus::Rejected;
            $locked->reviewed_by = $reviewer->id;
            $locked->reviewed_at = now();
            $locked->review_note = $reason;
            $locked->save();

            return $locked;
        });
    }
}
