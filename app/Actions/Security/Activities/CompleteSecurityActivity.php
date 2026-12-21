<?php

declare(strict_types=1);

namespace App\Actions\Security\Activities;

use App\Enums\SecurityActivityStatus;
use App\Models\SecurityActivity;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menandai aktivitas selesai dengan hasil & bukti. Waktu selesai = saat dicatat (tidak bisa diisi mundur).
 * Bukti wajib: realisasi tanpa bukti harus diklarifikasi sebelum nilai disahkan (Pedoman BAB 03).
 */
final class CompleteSecurityActivity
{
    public function __construct(private readonly EvidenceStore $evidence) {}

    /**
     * @param  list<UploadedFile>  $files
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityActivity $activity, User $actor, string $result, array $files): SecurityActivity
    {
        Gate::forUser($actor)->authorize('complete', $activity);

        $result = trim($result);
        if ($result === '') {
            throw ValidationException::withMessages(['result' => 'Hasil aktivitas wajib diisi.']);
        }

        if ($files === []) {
            throw ValidationException::withMessages(['evidence' => 'Lampirkan minimal satu bukti.']);
        }

        return DB::transaction(function () use ($activity, $result, $files): SecurityActivity {
            $locked = SecurityActivity::query()->lockForUpdate()->findOrFail($activity->getKey());

            if ($locked->status !== SecurityActivityStatus::Scheduled) {
                throw ValidationException::withMessages(['activity' => 'Aktivitas sudah tidak terjadwal.']);
            }

            $locked->status = SecurityActivityStatus::Done;
            $locked->completed_at = now();
            $locked->result = $result;
            $locked->evidence_paths = $this->evidence->store($files, 'activities');
            $locked->save();

            return $locked;
        });
    }
}
