<?php

declare(strict_types=1);

namespace App\Actions\Security\Incidents;

use App\Enums\SecurityIncidentStatus;
use App\Models\SecurityIncident;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Memajukan insiden ke tahap berikutnya (eskalasi → containment → recovery → post-mortem).
 * Waktu eskalasi dinilai terhadap SLA respons KPI Incident Response. Penutupan wajib memuat
 * akar masalah dan rencana pencegahan (post-mortem).
 */
final class AdvanceSecurityIncident
{
    public function __construct(private readonly EvidenceStore $evidence) {}

    /**
     * @param  list<UploadedFile>  $files
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(
        SecurityIncident $incident,
        User $actor,
        string $note,
        array $files = [],
        ?string $rootCause = null,
        ?string $prevention = null,
    ): SecurityIncident {
        Gate::forUser($actor)->authorize('advance', $incident);

        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages(['note' => 'Catatan tindakan wajib diisi.']);
        }

        return DB::transaction(function () use ($incident, $actor, $note, $files, $rootCause, $prevention): SecurityIncident {
            $locked = SecurityIncident::query()->lockForUpdate()->findOrFail($incident->getKey());
            $next = $locked->status->next();

            if ($next === null) {
                throw ValidationException::withMessages(['status' => 'Insiden sudah ditutup.']);
            }

            if ($next === SecurityIncidentStatus::Closed) {
                if (blank($rootCause) || blank($prevention)) {
                    throw ValidationException::withMessages(array_filter([
                        'root_cause' => blank($rootCause) ? 'Akar masalah wajib diisi saat menutup insiden.' : null,
                        'prevention' => blank($prevention) ? 'Rencana pencegahan wajib diisi saat menutup insiden.' : null,
                    ]));
                }

                $locked->root_cause = trim((string) $rootCause);
                $locked->prevention = trim((string) $prevention);
            }

            $column = $next->timestampColumn();
            if ($column !== null) {
                $locked->{$column} = now();
            }

            $locked->status = $next;
            $locked->save();

            $locked->updates()->create([
                'user_id' => $actor->id,
                'status' => $next,
                'note' => $note,
                'evidence_paths' => $this->evidence->store($files, 'incidents'),
            ]);

            return $locked;
        });
    }
}
