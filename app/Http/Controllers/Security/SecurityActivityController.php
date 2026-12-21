<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Actions\Security\Activities\CancelSecurityActivity;
use App\Actions\Security\Activities\CompleteSecurityActivity;
use App\Actions\Security\Activities\ScheduleSecurityActivity;
use App\Enums\Role;
use App\Enums\SecurityActivityStatus;
use App\Enums\SecurityActivityType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\CompleteSecurityActivityRequest;
use App\Http\Requests\Security\SaveSecurityActivityRequest;
use App\Http\Requests\Security\SecurityNoteRequest;
use App\Http\Resources\FormOptions;
use App\Http\Resources\Security\SecurityActivityResource;
use App\Models\SecurityActivity;
use App\Services\Security\EvidenceStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SecurityActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SecurityActivity::class);

        $status = $request->enum('status', SecurityActivityStatus::class) ?? SecurityActivityStatus::Scheduled;
        $type = $request->enum('type', SecurityActivityType::class);

        $activities = SecurityActivity::query()
            ->with(['project:id,code,name', 'assignee:id,name', 'canceller:id,name'])
            ->where('status', $status)
            ->when($type !== null, fn (Builder $query) => $query->where('type', $type))
            ->when($status === SecurityActivityStatus::Scheduled, fn (Builder $query) => $query->orderBy('due_date'))
            ->when($status !== SecurityActivityStatus::Scheduled, fn (Builder $query) => $query->latest('due_date'))
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('security/activities/index', [
            'activities' => SecurityActivityResource::collection($activities),
            'filters' => ['status' => $status->value, 'type' => $type?->value],
            'counts' => [
                'scheduled' => SecurityActivity::query()->where('status', SecurityActivityStatus::Scheduled)->count(),
                'overdue' => SecurityActivity::query()
                    ->where('status', SecurityActivityStatus::Scheduled)
                    ->where('due_date', '<', now()->toDateString())
                    ->count(),
            ],
            'options' => ['types' => FormOptions::enum(SecurityActivityType::class)],
            'max_files' => EvidenceStore::MAX_FILES,
            'can' => ['create' => $request->user()->can('create', SecurityActivity::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', SecurityActivity::class);

        return Inertia::render('security/activities/form', [
            'options' => [
                'types' => FormOptions::enum(SecurityActivityType::class),
                'projects' => FormOptions::projects($request->user()),
                'assignees' => FormOptions::users(Role::Cyber),
            ],
            'defaults' => [
                'assignee_id' => $request->user()->hasRole(Role::Cyber) ? $request->user()->id : null,
                'type' => $request->enum('type', SecurityActivityType::class)?->value,
            ],
        ]);
    }

    public function store(SaveSecurityActivityRequest $request, ScheduleSecurityActivity $schedule): RedirectResponse
    {
        $schedule->handle($request->user(), $request->activityData());

        Inertia::flash('success', 'Aktivitas dijadwalkan.');

        return to_route('security.activities.index');
    }

    public function complete(CompleteSecurityActivityRequest $request, SecurityActivity $activity, CompleteSecurityActivity $complete): RedirectResponse
    {
        $complete->handle($activity, $request->user(), $request->string('result')->toString(), $request->evidenceFiles());

        Inertia::flash('success', 'Aktivitas ditandai selesai.');

        return back();
    }

    public function cancel(SecurityNoteRequest $request, SecurityActivity $activity, CancelSecurityActivity $cancel): RedirectResponse
    {
        $cancel->handle($activity, $request->user(), $request->note() ?? '');

        Inertia::flash('success', 'Aktivitas ditandai N/A.');

        return back();
    }
}
