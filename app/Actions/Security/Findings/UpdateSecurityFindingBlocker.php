<?php

declare(strict_types=1);

namespace App\Actions\Security\Findings;

use App\Models\SecurityFinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat atau menghapus blocker temuan yang masih open (status Blocked pada master tracker, BAB 08).
 */
final class UpdateSecurityFindingBlocker
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityFinding $finding, User $actor, ?string $blocker): SecurityFinding
    {
        Gate::forUser($actor)->authorize('updateBlocker', $finding);

        if (! $finding->status->isOpen()) {
            throw ValidationException::withMessages(['blocker' => 'Temuan sudah tidak open.']);
        }

        $blocker = filled($blocker) ? trim((string) $blocker) : null;
        $finding->forceFill(['blocker' => $blocker])->save();

        return $finding;
    }
}
