<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\BugReportStatus;
use App\Enums\FeatureRequestStatus;
use App\Enums\ItemStatus;
use App\Enums\Role;
use App\Enums\SecurityActivityStatus;
use App\Enums\SecurityFindingStatus;
use App\Enums\SecurityIncidentStatus;
use App\Enums\SecurityReviewStatus;
use App\Http\Resources\EnumOption;
use App\Models\BugReport;
use App\Models\FeatureRequest;
use App\Models\Item;
use App\Models\KpiPeriod;
use App\Models\SecurityActivity;
use App\Models\SecurityFinding;
use App\Models\SecurityIncident;
use App\Models\SecurityReview;
use App\Models\User;
use App\Queries\ItemListQuery;
use App\Queries\ItemQueueQuery;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => EnumOption::of($user->role),
                ],
            ],
            'nav' => $user === null ? null : fn (): array => $this->navigation($user),
        ];
    }

    /**
     * Menu yang boleh diakses + angka badge. null = menu disembunyikan (tidak berwenang).
     *
     * @return array<string, int|bool|null>
     */
    private function navigation(User $user): array
    {
        return [
            'approval' => $user->can('viewApprovalQueue', Item::class) ? ItemQueueQuery::approval()->count() : null,
            'qa' => $user->can('viewQaQueue', Item::class) ? ItemQueueQuery::qa($user)->count() : null,
            'available' => $user->can('viewAvailable', Item::class)
                ? (new ItemListQuery($user))->availableQuery()->count()
                : null,
            // Manager: jumlah yang menunggu persetujuan; peran lain: tidak ada badge.
            'featureRequests' => $user->can('viewAny', FeatureRequest::class)
                ? ($user->can('viewReviewQueue', FeatureRequest::class)
                    ? FeatureRequest::query()->where('status', FeatureRequestStatus::Pending)->count()
                    : true)
                : null,
            // Sama seperti permintaan fitur: Manager melihat jumlah yang menunggu.
            'bugReports' => $user->can('viewAny', BugReport::class)
                ? ($user->can('viewReviewQueue', BugReport::class)
                    ? BugReport::query()->where('status', BugReportStatus::Pending)->count()
                    : true)
                : null,
            // Chief: jumlah fitur + bug yang diteruskan Manager dan menunggu keputusannya.
            'needApproval' => $user->can('viewNeedApproval', FeatureRequest::class)
                ? FeatureRequest::query()->where('status', FeatureRequestStatus::AwaitingChief)->count()
                    + BugReport::query()->where('status', BugReportStatus::AwaitingChief)->count()
                : null,
            ...$this->securityNavigation($user),
            'kpi' => $user->can('viewAny', KpiPeriod::class),
            'settings' => $user->can('viewSettings', KpiPeriod::class),
            'users' => $user->can('viewAny', User::class),
        ];
    }

    /**
     * Menu Keamanan. Badge: Manager = temuan menunggu persetujuan; Cyber Security = pekerjaan yang
     * menunggu tindakannya (siap retest, clearance diminta, aktivitas jatuh tempo).
     *
     * @return array<string, int|bool|null>
     */
    private function securityNavigation(User $user): array
    {
        $cyber = $user->hasRole(Role::Cyber);

        return [
            'securityFindings' => $user->can('viewAny', SecurityFinding::class)
                ? match (true) {
                    $user->can('viewReviewQueue', SecurityFinding::class) => SecurityFinding::query()
                        ->where('status', SecurityFindingStatus::Pending)->count(),
                    $cyber => SecurityFinding::query()
                        ->where('status', SecurityFindingStatus::InProgress)
                        ->whereHas('item', fn ($query) => $query->where('status', ItemStatus::Done))
                        ->count(),
                    default => true,
                }
                : null,
            'securityIncidents' => $user->can('viewAny', SecurityIncident::class)
                ? SecurityIncident::query()->where('status', '!=', SecurityIncidentStatus::Closed)->count()
                : null,
            'securityReviews' => $user->can('viewAny', SecurityReview::class)
                ? ($cyber ? SecurityReview::query()->where('status', SecurityReviewStatus::Requested)->count() : true)
                : null,
            'securityActivities' => $user->can('viewAny', SecurityActivity::class)
                ? ($cyber
                    ? SecurityActivity::query()
                        ->where('assignee_id', $user->id)
                        ->where('status', SecurityActivityStatus::Scheduled)
                        ->where('due_date', '<=', now()->toDateString())
                        ->count()
                    : true)
                : null,
        ];
    }
}
