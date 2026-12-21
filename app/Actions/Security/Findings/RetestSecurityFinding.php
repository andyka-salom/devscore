<?php

declare(strict_types=1);

namespace App\Actions\Security\Findings;

use App\Actions\Items\CreateItem;
use App\Enums\ItemStatus;
use App\Enums\RetestResult;
use App\Enums\SecurityFindingStatus;
use App\Models\ItemStatusLog;
use App\Models\SecurityFinding;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Retest setelah item bug perbaikan selesai (done). Lulus → temuan closed. Gagal → item bug lanjutan
 * dibuat dan temuan tetap dalam perbaikan ("Temuan tetap open sampai retest berhasil", SOP-CS-002).
 */
final class RetestSecurityFinding
{
    public function __construct(
        private readonly CreateItem $createItem,
        private readonly EvidenceStore $evidence,
    ) {}

    /**
     * @param  list<UploadedFile>  $files
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityFinding $finding, User $tester, RetestResult $result, string $notes, array $files = []): SecurityFinding
    {
        Gate::forUser($tester)->authorize('retest', $finding);

        $notes = trim($notes);
        if ($notes === '') {
            throw ValidationException::withMessages(['notes' => 'Catatan hasil retest wajib diisi.']);
        }

        return DB::transaction(function () use ($finding, $tester, $result, $notes, $files): SecurityFinding {
            $locked = SecurityFinding::query()
                ->with(['project', 'item'])
                ->lockForUpdate()
                ->findOrFail($finding->getKey());

            if (! $locked->isReadyForRetest()) {
                throw ValidationException::withMessages([
                    'finding' => 'Retest hanya bisa dilakukan setelah item bug perbaikan disetujui (Selesai).',
                ]);
            }

            $readyAt = ItemStatusLog::query()
                ->where('item_id', $locked->item_id)
                ->where('to_status', ItemStatus::Done)
                ->latest('created_at')
                ->latest('id')
                ->value('created_at');

            $locked->retests()->create([
                'item_id' => $locked->item_id,
                'retested_by' => $tester->id,
                'result' => $result,
                'notes' => $notes,
                'evidence_paths' => $this->evidence->store($files, 'retests'),
                'ready_at' => $readyAt,
            ]);

            $locked->retest_count++;

            if ($result === RetestResult::Passed) {
                $locked->status = SecurityFindingStatus::Closed;
                $locked->closed_at = now();
            } else {
                $item = $this->createItem->store($locked->project, $tester, FindingItemData::from($locked, $notes));
                $locked->item_id = $item->id;
            }

            $locked->save();

            return $locked;
        });
    }
}
