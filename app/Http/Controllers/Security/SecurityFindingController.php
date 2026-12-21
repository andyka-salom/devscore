<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Actions\Security\Findings\ApproveSecurityFinding;
use App\Actions\Security\Findings\RejectSecurityFinding;
use App\Actions\Security\Findings\ReportSecurityFinding;
use App\Actions\Security\Findings\RetestSecurityFinding;
use App\Actions\Security\Findings\UpdateSecurityFindingBlocker;
use App\Enums\RetestResult;
use App\Enums\SecurityFindingStatus;
use App\Enums\SecuritySeverity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\RetestSecurityFindingRequest;
use App\Http\Requests\Security\SaveSecurityFindingRequest;
use App\Http\Requests\Security\SecurityNoteRequest;
use App\Http\Requests\Security\UpdateFindingBlockerRequest;
use App\Http\Resources\FormOptions;
use App\Http\Resources\Security\SecurityFindingResource;
use App\Models\Project;
use App\Models\SecurityFinding;
use App\Services\Security\EvidenceStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SecurityFindingController extends Controller
{
    private const array RELATIONS = ['project:id,code,name', 'reporter:id,name', 'reviewer:id,name', 'item.project:id,code'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SecurityFinding::class);

        $status = $request->enum('status', SecurityFindingStatus::class);
        $severity = $request->enum('severity', SecuritySeverity::class);

        $counts = SecurityFinding::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $findings = SecurityFinding::query()
            ->with(self::RELATIONS)
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->when($severity !== null, fn (Builder $query) => $query->where('severity', $severity))
            ->latest('found_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('security/findings/index', [
            'findings' => SecurityFindingResource::collection($findings),
            'filters' => ['status' => $status?->value, 'severity' => $severity?->value],
            'counts' => [
                'all' => (int) $counts->sum(),
                'pending' => (int) ($counts[SecurityFindingStatus::Pending->value] ?? 0),
                'in_progress' => (int) ($counts[SecurityFindingStatus::InProgress->value] ?? 0),
                'closed' => (int) ($counts[SecurityFindingStatus::Closed->value] ?? 0),
                'rejected' => (int) ($counts[SecurityFindingStatus::Rejected->value] ?? 0),
            ],
            'open_critical' => SecurityFinding::query()
                ->whereIn('status', [SecurityFindingStatus::Pending, SecurityFindingStatus::InProgress])
                ->where('severity', SecuritySeverity::Critical)
                ->count(),
            'options' => ['severities' => FormOptions::enum(SecuritySeverity::class)],
            'can' => ['create' => $request->user()->can('create', SecurityFinding::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', SecurityFinding::class);

        return Inertia::render('security/findings/form', [
            'options' => [
                'projects' => FormOptions::projects($request->user()),
                'severities' => FormOptions::enum(SecuritySeverity::class),
            ],
            'defaults' => ['project_id' => $request->integer('project') ?: null],
            'max_files' => EvidenceStore::MAX_FILES,
        ]);
    }

    public function store(SaveSecurityFindingRequest $request, ReportSecurityFinding $report): RedirectResponse
    {
        $project = Project::query()->findOrFail($request->integer('project_id'));
        $finding = $report->handle($project, $request->user(), $request->findingData(), $request->evidenceFiles());

        Inertia::flash('success', 'Temuan kerentanan dicatat dan dieskalasi ke Manager.');

        return to_route('security.findings.show', $finding);
    }

    public function show(Request $request, SecurityFinding $finding): Response
    {
        $this->authorize('view', $finding);

        $finding->load([...self::RELATIONS, 'retests.retester:id,name']);

        return Inertia::render('security/findings/show', [
            'finding' => SecurityFindingResource::make($finding)->resolve($request),
            'options' => ['retest_results' => FormOptions::enum(RetestResult::class)],
            'max_files' => EvidenceStore::MAX_FILES,
        ]);
    }

    public function approve(SecurityNoteRequest $request, SecurityFinding $finding, ApproveSecurityFinding $approve): RedirectResponse
    {
        $approved = $approve->handle($finding, $request->user(), $request->note());
        $approved->load('item.project:id,code');

        Inertia::flash('success', "Temuan disetujui dan masuk sebagai bug {$approved->item?->code}.");

        return back();
    }

    public function reject(SecurityNoteRequest $request, SecurityFinding $finding, RejectSecurityFinding $reject): RedirectResponse
    {
        $reject->handle($finding, $request->user(), $request->note() ?? '');

        Inertia::flash('success', 'Temuan ditolak.');

        return back();
    }

    public function retest(RetestSecurityFindingRequest $request, SecurityFinding $finding, RetestSecurityFinding $retest): RedirectResponse
    {
        $result = $request->result();
        $updated = $retest->handle($finding, $request->user(), $result, $request->string('notes')->toString(), $request->evidenceFiles());
        $updated->load('item.project:id,code');

        Inertia::flash('success', $result === RetestResult::Passed
            ? 'Retest lulus. Temuan ditutup.'
            : "Retest gagal. Bug lanjutan {$updated->item?->code} dibuat.");

        return back();
    }

    public function blocker(UpdateFindingBlockerRequest $request, SecurityFinding $finding, UpdateSecurityFindingBlocker $update): RedirectResponse
    {
        $update->handle($finding, $request->user(), $request->input('blocker'));

        Inertia::flash('success', 'Blocker diperbarui.');

        return back();
    }
}
