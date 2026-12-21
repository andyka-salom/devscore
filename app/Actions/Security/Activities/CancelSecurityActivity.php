<?php

declare(strict_types=1);

namespace App\Actions\Security\Activities;

use App\Enums\SecurityActivityStatus;
use App\Models\SecurityActivity;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Manager menyetujui aktivitas tidak dilaksanakan (N/A): dikeluarkan dari penyebut KPI. Alasan wajib.
 */
final class CancelSecurityActivity
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityActivity $activity, User $manager, string $reason): SecurityActivity
    {
        Gate::forUser($manager)->authorize('cancel', $activity);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['note' => 'Alasan N/A wajib diisi.']);
        }

        return DB::transaction(function () use ($activity, $manager, $reason): SecurityActivity {
            $locked = SecurityActivity::query()->lockForUpdate()->findOrFail($activity->getKey());

            if ($locked->status !== SecurityActivityStatus::Scheduled) {
                throw ValidationException::withMessages(['activity' => 'Aktivitas sudah tidak terjadwal.']);
            }

            $locked->status = SecurityActivityStatus::Cancelled;
            $locked->cancelled_by = $manager->id;
            $locked->cancel_reason = $reason;
            $locked->save();

            return $locked;
        });
    }
}
