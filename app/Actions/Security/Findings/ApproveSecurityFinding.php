<?php

declare(strict_types=1);

namespace App\Actions\Security\Findings;

use App\Actions\Items\CreateItem;
use App\Enums\SecurityFindingStatus;
use App\Models\SecurityFinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Manager menyetujui temuan: item bug perbaikan dibuat di backlog project (alur Programmer → QA → Manager).
 * Setelah item selesai, Cyber Security melakukan retest pada temuan.
 */
final class ApproveSecurityFinding
{
    public function __construct(private readonly CreateItem $createItem) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(SecurityFinding $finding, User $reviewer, ?string $note = null): SecurityFinding
    {
        Gate::forUser($reviewer)->authorize('review', $finding);

        return DB::transaction(function () use ($finding, $reviewer, $note): SecurityFinding {
            $locked = SecurityFinding::query()
                ->with(['project', 'reporter'])
                ->lockForUpdate()
                ->findOrFail($finding->getKey());

            if ($locked->status !== SecurityFindingStatus::Pending) {
                throw ValidationException::withMessages(['finding' => 'Temuan sudah diproses.']);
            }

            $item = $this->createItem->store($locked->project, $locked->reporter, FindingItemData::from($locked));

            $locked->status = SecurityFindingStatus::InProgress;
            $locked->reviewed_by = $reviewer->id;
            $locked->reviewed_at = now();
            $locked->review_note = $note;
            $locked->item_id = $item->id;
            $locked->save();

            return $locked;
        });
    }
}
