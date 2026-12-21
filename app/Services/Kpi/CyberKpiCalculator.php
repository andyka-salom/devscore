<?php

declare(strict_types=1);

namespace App\Services\Kpi;

use App\Enums\CyberIndicator;
use App\Enums\ItemStatus;
use App\Enums\Role;
use App\Enums\SecurityActivityStatus;
use App\Enums\SecurityActivityType;
use App\Enums\SecurityFindingStatus;
use App\Enums\SecurityReviewStatus;
use App\Enums\SettingKey;
use App\Models\ItemStatusLog;
use App\Models\SecurityActivity;
use App\Models\SecurityFinding;
use App\Models\SecurityFindingRetest;
use App\Models\SecurityIncident;
use App\Models\SecurityReview;
use App\Models\User;
use App\Services\Security\SecuritySla;
use App\Services\SettingRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * KPI Cyber Security (Pedoman HS-IT-CS-001 BAB 03). Rentang [from, to] inklusif per tanggal.
 *
 * Setiap indikator rasio dihitung dari tindakan yang berada dalam kendali Cyber Security:
 * realisasi = tindakan tepat waktu ÷ tindakan yang sudah bisa dinilai (on_time + late).
 * Tindakan yang belum dilakukan dan belum jatuh tempo berstatus pending: tidak dihitung, tetapi
 * membuat skor sementara. Tindakan wajib yang lewat jatuh tempo tanpa dikerjakan bernilai late.
 *
 * Poin indikator = min(bobot, realisasi ÷ target × bobot). Indikator tanpa tindakan = N/A; nilai akhir
 * = total poin indikator aktif ÷ total bobot aktif × 100 (N/A tidak otomatis 100%).
 * Security Awareness = jumlah edukasi selesai ÷ (target per bulan × pecahan bulan).
 *
 * Kepemilikan tindakan: temuan & insiden = pelapornya; aktivitas = penanggung jawab; clearance =
 * reviewer yang memutuskan, atau semua Cyber Security bila belum ada yang memutuskan.
 */
final class CyberKpiCalculator
{
    public function __construct(
        private readonly SettingRepository $settings,
        private readonly SecuritySla $sla,
    ) {}

    public function calculate(User $user, CarbonImmutable $from, CarbonImmutable $to, float $monthFraction): KpiResult
    {
        $start = $from->startOfDay();
        $end = $to->endOfDay();
        $now = CarbonImmutable::now();

        $actions = [
            ...$this->findingResponses($user, $start, $end),
            ...$this->retests($user, $start, $end, $now),
            ...$this->incidentResponses($user, $start, $end, $now),
            ...$this->releaseReviews($user, $from, $to, $now),
            ...$this->activities($user, $from, $to, $now),
        ];

        $awareness = $this->awareness($user, $start, $end);
        $actions = [...$actions, ...$awareness];

        usort($actions, fn (array $a, array $b): int => strcmp((string) $a['start'], (string) $b['start']));

        $config = $this->settings->array(SettingKey::CyberIndicators);
        $defaults = (array) SettingKey::CyberIndicators->defaultValue();
        $indicators = [];
        $pending = false;

        foreach (CyberIndicator::cases() as $indicator) {
            $entry = (array) ($config[$indicator->value] ?? $defaults[$indicator->value]);
            $weight = (float) ($entry['weight'] ?? 0);
            $target = (float) ($entry['target'] ?? 0);
            $rows = array_values(array_filter($actions, fn (array $row): bool => $row['indicator'] === $indicator->value));

            $indicators[] = $indicator->isCount()
                ? $this->countIndicator($indicator, $weight, $target * $monthFraction, count($rows))
                : $this->ratioIndicator($indicator, $weight, $target, $rows);

            $pending = $pending || in_array(SecuritySla::PENDING, array_column($rows, 'state'), true);
        }

        $active = array_filter($indicators, fn (array $row): bool => $row['points'] !== null);
        $activeWeight = array_sum(array_column($active, 'weight'));
        $totalPoints = array_sum(array_column($active, 'points'));
        $final = $activeWeight > 0 ? $totalPoints / $activeWeight * 100 : null;

        return new KpiResult(
            userId: $user->id,
            name: $user->name,
            role: Role::Cyber,
            metrics: [
                'indicators' => array_map(fn (array $row): array => [
                    ...$row,
                    'realization' => $this->round($row['realization']),
                    'points' => $row['points'] === null ? null : round($row['points'], 2),
                ], $indicators),
                'active_weight' => $activeWeight,
                'total_points' => round($totalPoints, 2),
                ...$this->sharedFixSla($start, $end, $now),
            ],
            finalScore: $this->round($final),
            items: $actions,
            provisional: count($active) < count($indicators) || $pending,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function ratioIndicator(CyberIndicator $indicator, float $weight, float $target, array $rows): array
    {
        $states = array_column($rows, 'state');
        $onTime = count(array_keys($states, SecuritySla::ON_TIME, true));
        $late = count(array_keys($states, SecuritySla::LATE, true));
        $decided = $onTime + $late;
        $realization = $decided > 0 ? $onTime / $decided * 100 : null;

        return [
            ...$this->indicatorBase($indicator, $weight, $target),
            'achieved' => $onTime,
            'decided' => $decided,
            'pending' => count($rows) - $decided,
            'expected' => null,
            'realization' => $realization,
            'points' => $realization === null ? null : $this->points($weight, $realization, $target),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function countIndicator(CyberIndicator $indicator, float $weight, float $expected, int $count): array
    {
        $realization = $expected > 0 ? $count / $expected * 100 : null;

        return [
            ...$this->indicatorBase($indicator, $weight, $expected),
            'achieved' => $count,
            'decided' => $count,
            'pending' => 0,
            'expected' => round($expected, 2),
            'realization' => $realization,
            'points' => $realization === null ? null : $this->points($weight, $realization, 100.0),
        ];
    }

    /**
     * @return array{key: string, label: string, definition: string, weight: float, target: float, is_count: bool}
     */
    private function indicatorBase(CyberIndicator $indicator, float $weight, float $target): array
    {
        return [
            'key' => $indicator->value,
            'label' => $indicator->label(),
            'definition' => $indicator->definition(),
            'weight' => $weight,
            'target' => round($target, 2),
            'is_count' => $indicator->isCount(),
        ];
    }

    private function points(float $weight, float $realization, float $target): float
    {
        return $target > 0 ? min($weight, $realization / $target * $weight) : $weight;
    }

    /**
     * Eskalasi temuan: dari ditemukan hingga dilaporkan ke Manager, dibanding SLA respons.
     *
     * @return list<array<string, mixed>>
     */
    private function findingResponses(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return SecurityFinding::query()
            ->where('reported_by', $user->id)
            ->whereBetween('found_at', [$start, $end])
            ->get(['id', 'title', 'severity', 'found_at', 'created_at'])
            ->map(fn (SecurityFinding $finding): array => $this->row(
                CyberIndicator::VulnerabilityManagement,
                "Eskalasi temuan ({$finding->severity->label()})",
                $finding->title,
                route('security.findings.show', $finding->id),
                $finding->found_at,
                $finding->created_at,
                $this->sla->responseState($finding->severity, $finding->found_at, $finding->created_at ?? $finding->found_at),
            ))
            ->all();
    }

    /**
     * Retest: dari item bug perbaikan selesai hingga retest dicatat, dibanding SLA retest.
     * Termasuk perbaikan yang sudah siap tetapi belum di-retest (pending / late).
     *
     * @return list<array<string, mixed>>
     */
    private function retests(User $user, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $now): array
    {
        $done = SecurityFindingRetest::query()
            ->whereHas('finding', fn ($query) => $query->where('reported_by', $user->id))
            ->whereBetween('ready_at', [$start, $end])
            ->with('finding:id,title')
            ->get()
            ->map(fn (SecurityFindingRetest $retest): array => $this->row(
                CyberIndicator::VulnerabilityManagement,
                "Retest ({$retest->result->label()})",
                $retest->finding->title,
                route('security.findings.show', $retest->security_finding_id),
                $retest->ready_at,
                $retest->created_at,
                $this->sla->retestState($retest->ready_at ?? $now, $retest->created_at),
            ))
            ->all();

        $awaiting = SecurityFinding::query()
            ->where('reported_by', $user->id)
            ->where('status', SecurityFindingStatus::InProgress)
            ->whereHas('item', fn ($query) => $query->where('status', ItemStatus::Done))
            ->get(['id', 'title', 'item_id']);

        $readyAt = ItemStatusLog::query()
            ->whereIn('item_id', $awaiting->pluck('item_id')->filter())
            ->where('to_status', ItemStatus::Done)
            ->selectRaw('item_id, max(created_at) as ready_at')
            ->groupBy('item_id')
            ->pluck('ready_at', 'item_id');

        $open = [];
        foreach ($awaiting as $finding) {
            $ready = $readyAt[$finding->item_id] ?? null;
            if ($ready === null) {
                continue;
            }

            $ready = CarbonImmutable::parse((string) $ready);
            if (! $ready->between($start, $end)) {
                continue;
            }

            $open[] = $this->row(
                CyberIndicator::VulnerabilityManagement,
                'Retest (belum dilakukan)',
                $finding->title,
                route('security.findings.show', $finding->id),
                $ready,
                null,
                $this->sla->retestState($ready, null, $now),
            );
        }

        return [...$done, ...$open];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function incidentResponses(User $user, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $now): array
    {
        return SecurityIncident::query()
            ->where('reported_by', $user->id)
            ->whereBetween('detected_at', [$start, $end])
            ->get(['id', 'title', 'severity', 'detected_at', 'escalated_at'])
            ->map(fn (SecurityIncident $incident): array => $this->row(
                CyberIndicator::IncidentResponse,
                "Eskalasi insiden ({$incident->severity->label()})",
                $incident->title,
                route('security.incidents.show', $incident->id),
                $incident->detected_at,
                $incident->escalated_at,
                $this->sla->responseState($incident->severity, $incident->detected_at, $incident->escalated_at, $now),
            ))
            ->all();
    }

    /**
     * Release berisiko dengan go-live dalam rentang: dinilai tepat waktu bila rekomendasi diberikan
     * paling lambat pada hari go-live.
     *
     * @return list<array<string, mixed>>
     */
    private function releaseReviews(User $user, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $now): array
    {
        return SecurityReview::query()
            ->where('is_risky', true)
            ->where('status', '!=', SecurityReviewStatus::Cancelled)
            ->whereBetween('go_live_date', [$from->toDateString(), $to->toDateString()])
            ->where(fn ($query) => $query->where('reviewer_id', $user->id)->orWhereNull('reviewer_id'))
            ->get(['id', 'title', 'go_live_date', 'decided_at'])
            ->map(function (SecurityReview $review) use ($now): array {
                $deadline = CarbonImmutable::instance($review->go_live_date)->endOfDay();

                return $this->row(
                    CyberIndicator::ApplicationSecurity,
                    'Security clearance',
                    $review->title,
                    route('security.reviews.show', $review->id),
                    $deadline->startOfDay(),
                    $review->decided_at,
                    $this->deadlineState($deadline, $review->decided_at, $now),
                    $deadline,
                );
            })
            ->all();
    }

    /**
     * Aktivitas rutin terjadwal (selain awareness) yang jatuh tempo dalam rentang, kecuali N/A.
     *
     * @return list<array<string, mixed>>
     */
    private function activities(User $user, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $now): array
    {
        return SecurityActivity::query()
            ->where('assignee_id', $user->id)
            ->where('status', '!=', SecurityActivityStatus::Cancelled)
            ->where('type', '!=', SecurityActivityType::Awareness)
            ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'type', 'title', 'due_date', 'status', 'completed_at'])
            ->map(function (SecurityActivity $activity) use ($now): array {
                $deadline = CarbonImmutable::instance($activity->due_date)->endOfDay();

                return $this->row(
                    $activity->type->indicator(),
                    $activity->type->label(),
                    $activity->title,
                    route('security.activities.index', ['status' => $activity->status->value]),
                    $deadline->startOfDay(),
                    $activity->completed_at,
                    $this->deadlineState($deadline, $activity->completed_at, $now),
                    $deadline,
                );
            })
            ->all();
    }

    /**
     * Edukasi security awareness yang selesai dalam rentang.
     *
     * @return list<array<string, mixed>>
     */
    private function awareness(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return SecurityActivity::query()
            ->where('assignee_id', $user->id)
            ->where('type', SecurityActivityType::Awareness)
            ->where('status', SecurityActivityStatus::Done)
            ->whereBetween('completed_at', [$start, $end])
            ->get(['id', 'type', 'title', 'due_date', 'completed_at'])
            ->map(fn (SecurityActivity $activity): array => $this->row(
                CyberIndicator::SecurityAwareness,
                $activity->type->label(),
                $activity->title,
                route('security.activities.index', ['status' => SecurityActivityStatus::Done->value]),
                $activity->completed_at ?? $activity->due_date,
                $activity->completed_at,
                SecuritySla::ON_TIME,
            ))
            ->all();
    }

    private function deadlineState(CarbonImmutable $deadline, ?CarbonInterface $doneAt, CarbonImmutable $now): string
    {
        if ($doneAt !== null) {
            return $doneAt->lessThanOrEqualTo($deadline) ? SecuritySla::ON_TIME : SecuritySla::LATE;
        }

        return $now->lessThanOrEqualTo($deadline) ? SecuritySla::PENDING : SecuritySla::LATE;
    }

    /**
     * Tingkat perbaikan temuan sesuai SLA (KPI bersama Programmer/QA/vendor, tidak masuk skor individu):
     * temuan seluruh tim yang batas perbaikannya dalam rentang dan sudah lewat.
     *
     * @return array{findings_reported: int, findings_closed: int, fix_due: int, fix_on_time: int, fix_rate: float|null}
     */
    private function sharedFixSla(CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $now): array
    {
        $reported = SecurityFinding::query()
            ->where('status', '!=', SecurityFindingStatus::Rejected)
            ->whereBetween('found_at', [$start, $end]);

        $due = SecurityFinding::query()
            ->where('status', '!=', SecurityFindingStatus::Rejected)
            ->whereBetween('fix_due_at', [$start, $end->min($now)])
            ->get(['id', 'status', 'fix_due_at', 'closed_at']);

        $onTime = $due->filter(fn (SecurityFinding $finding): bool => $finding->closed_at !== null
            && $finding->closed_at->lessThanOrEqualTo($finding->fix_due_at))->count();

        return [
            'findings_reported' => (clone $reported)->count(),
            'findings_closed' => (clone $reported)->where('status', SecurityFindingStatus::Closed)->count(),
            'fix_due' => $due->count(),
            'fix_on_time' => $onTime,
            'fix_rate' => $due->isEmpty() ? null : round($onTime / $due->count() * 100, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(
        CyberIndicator $indicator,
        string $kind,
        string $title,
        string $url,
        ?CarbonInterface $start,
        ?CarbonInterface $doneAt,
        string $state,
        ?CarbonInterface $due = null,
    ): array {
        return [
            'indicator' => $indicator->value,
            'kind' => $kind,
            'title' => $title,
            'url' => $url,
            'start' => $start?->toIso8601String(),
            'due' => $due?->toIso8601String(),
            'done_at' => $doneAt?->toIso8601String(),
            'state' => $state,
        ];
    }

    private function round(?float $value): ?float
    {
        return $value === null ? null : round($value, 1);
    }
}
