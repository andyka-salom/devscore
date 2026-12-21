<?php

declare(strict_types=1);

namespace App\Actions\Security\Reviews;

use App\Enums\SecurityReviewStatus;
use App\Models\SecurityReview;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan permintaan clearance (release batal / ditunda tanpa jadwal). Alasan wajib.
 */
final class CancelSecurityReview
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityReview $review, User $actor, string $reason): SecurityReview
    {
        Gate::forUser($actor)->authorize('cancel', $review);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['note' => 'Alasan pembatalan wajib diisi.']);
        }

        return DB::transaction(function () use ($review, $reason): SecurityReview {
            $locked = SecurityReview::query()->lockForUpdate()->findOrFail($review->getKey());

            if (! $locked->isRequested()) {
                throw ValidationException::withMessages(['review' => 'Permintaan clearance sudah diproses.']);
            }

            $locked->status = SecurityReviewStatus::Cancelled;
            $locked->cancel_reason = $reason;
            $locked->save();

            return $locked;
        });
    }
}
