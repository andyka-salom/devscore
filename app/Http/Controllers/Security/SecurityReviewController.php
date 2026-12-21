<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Actions\Security\Reviews\CancelSecurityReview;
use App\Actions\Security\Reviews\DecideSecurityReview;
use App\Actions\Security\Reviews\RequestSecurityReview;
use App\Enums\SecurityReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\DecideSecurityReviewRequest;
use App\Http\Requests\Security\SaveSecurityReviewRequest;
use App\Http\Requests\Security\SecurityNoteRequest;
use App\Http\Resources\EnumOption;
use App\Http\Resources\FormOptions;
use App\Http\Resources\Security\SecurityReviewResource;
use App\Models\Project;
use App\Models\SecurityReview;
use App\Models\User;
use App\Services\Security\EvidenceStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SecurityReviewController extends Controller
{
    private const array RELATIONS = ['project:id,code,name', 'requester:id,name', 'reviewer:id,name'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SecurityReview::class);

        $user = $request->user();
        $status = $request->enum('status', SecurityReviewStatus::class);
        $base = $this->visibleTo($user);

        $reviews = (clone $base)
            ->with(self::RELATIONS)
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderByRaw('case when status = ? then 0 else 1 end', [SecurityReviewStatus::Requested->value])
            ->orderBy('go_live_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('security/reviews/index', [
            'reviews' => SecurityReviewResource::collection($reviews),
            'filters' => ['status' => $status?->value],
            'counts' => [
                'requested' => (clone $base)->where('status', SecurityReviewStatus::Requested)->count(),
            ],
            'can' => ['create' => $user->can('create', SecurityReview::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', SecurityReview::class);

        return Inertia::render('security/reviews/form', [
            'options' => ['projects' => FormOptions::projects($request->user())],
            'defaults' => ['project_id' => $request->integer('project') ?: null],
        ]);
    }

    public function store(SaveSecurityReviewRequest $request, RequestSecurityReview $requestReview): RedirectResponse
    {
        $project = Project::query()->findOrFail($request->integer('project_id'));
        $review = $requestReview->handle($project, $request->user(), $request->reviewData());

        Inertia::flash('success', 'Permintaan security clearance dikirim ke Cyber Security.');

        return to_route('security.reviews.show', $review);
    }

    public function show(Request $request, SecurityReview $review): Response
    {
        $this->authorize('view', $review);

        $review->load(self::RELATIONS);

        return Inertia::render('security/reviews/show', [
            'review' => SecurityReviewResource::make($review)->resolve($request),
            'options' => ['decisions' => array_map(EnumOption::of(...), SecurityReviewStatus::decisions())],
            'max_files' => EvidenceStore::MAX_FILES,
        ]);
    }

    public function decide(DecideSecurityReviewRequest $request, SecurityReview $review, DecideSecurityReview $decide): RedirectResponse
    {
        $decided = $decide->handle($review, $request->user(), $request->decision(), $request->note(), $request->evidenceFiles());

        Inertia::flash('success', "Rekomendasi dicatat: {$decided->status->label()}.");

        return back();
    }

    public function cancel(SecurityNoteRequest $request, SecurityReview $review, CancelSecurityReview $cancel): RedirectResponse
    {
        $cancel->handle($review, $request->user(), $request->note() ?? '');

        Inertia::flash('success', 'Permintaan clearance dibatalkan.');

        return back();
    }

    /**
     * @return Builder<SecurityReview>
     */
    private function visibleTo(User $user): Builder
    {
        return SecurityReview::query()
            ->when(! $user->seesAllProjects(), fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereIn('project_id', $user->projects()->select('projects.id'))
                ->orWhere('requested_by', $user->id)));
    }
}
