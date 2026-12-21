<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Actions\Security\Incidents\AdvanceSecurityIncident;
use App\Actions\Security\Incidents\ReportSecurityIncident;
use App\Enums\SecurityIncidentStatus;
use App\Enums\SecuritySeverity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\AdvanceSecurityIncidentRequest;
use App\Http\Requests\Security\SaveSecurityIncidentRequest;
use App\Http\Resources\FormOptions;
use App\Http\Resources\Security\SecurityIncidentResource;
use App\Models\SecurityIncident;
use App\Services\Security\EvidenceStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SecurityIncidentController extends Controller
{
    private const array RELATIONS = ['project:id,code,name', 'reporter:id,name'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SecurityIncident::class);

        $open = $request->string('state')->toString() !== 'closed';

        $incidents = SecurityIncident::query()
            ->with(self::RELATIONS)
            ->when($open, fn (Builder $query) => $query->where('status', '!=', SecurityIncidentStatus::Closed))
            ->when(! $open, fn (Builder $query) => $query->where('status', SecurityIncidentStatus::Closed))
            ->latest('detected_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('security/incidents/index', [
            'incidents' => SecurityIncidentResource::collection($incidents),
            'filters' => ['state' => $open ? 'open' : 'closed'],
            'counts' => [
                'open' => SecurityIncident::query()->where('status', '!=', SecurityIncidentStatus::Closed)->count(),
                'closed' => SecurityIncident::query()->where('status', SecurityIncidentStatus::Closed)->count(),
            ],
            'can' => ['create' => $request->user()->can('create', SecurityIncident::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', SecurityIncident::class);

        return Inertia::render('security/incidents/form', [
            'options' => [
                'projects' => FormOptions::projects($request->user()),
                'severities' => FormOptions::enum(SecuritySeverity::class),
            ],
            'max_files' => EvidenceStore::MAX_FILES,
        ]);
    }

    public function store(SaveSecurityIncidentRequest $request, ReportSecurityIncident $report): RedirectResponse
    {
        $incident = $report->handle($request->user(), $request->incidentData(), $request->evidenceFiles());

        Inertia::flash('success', 'Insiden dicatat. Segera eskalasi sesuai SLA.');

        return to_route('security.incidents.show', $incident);
    }

    public function show(Request $request, SecurityIncident $incident): Response
    {
        $this->authorize('view', $incident);

        $incident->load([...self::RELATIONS, 'updates.user:id,name']);

        return Inertia::render('security/incidents/show', [
            'incident' => SecurityIncidentResource::make($incident)->resolve($request),
            'max_files' => EvidenceStore::MAX_FILES,
        ]);
    }

    public function advance(AdvanceSecurityIncidentRequest $request, SecurityIncident $incident, AdvanceSecurityIncident $advance): RedirectResponse
    {
        $updated = $advance->handle(
            $incident,
            $request->user(),
            $request->string('note')->toString(),
            $request->evidenceFiles(),
            $request->rootCause(),
            $request->prevention(),
        );

        Inertia::flash('success', "Insiden masuk tahap {$updated->status->label()}.");

        return back();
    }
}
