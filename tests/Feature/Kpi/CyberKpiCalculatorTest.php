<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\SecurityActivityType;
use App\Enums\SecuritySeverity;
use App\Models\SecurityActivity;
use App\Models\SecurityFinding;
use App\Models\SecurityIncident;
use App\Models\User;
use App\Services\Kpi\KpiCalculator;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-02 09:00', 'Asia/Jakarta'));
});

/** @return array<string, array<string, mixed>> indikator hasil KPI, diindeks per key */
function cyberIndicators(array $metrics): array
{
    return collect($metrics['indicators'])->keyBy('key')->all();
}

/** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
function cyberOctober(): array
{
    return [CarbonImmutable::parse('2026-10-01'), CarbonImmutable::parse('2026-10-31')];
}

function cyberActivity(User $cyber, SecurityActivityType $type, string $due, ?string $completedAt): SecurityActivity
{
    $factory = SecurityActivity::factory()->state([
        'type' => $type,
        'assignee_id' => $cyber->id,
        'due_date' => $due,
    ]);

    return ($completedAt === null ? $factory : $factory->done($completedAt))->create();
}

it('menghitung skor sesuai pedoman: poin = min(bobot, realisasi ÷ target × bobot), N/A dikeluarkan', function (): void {
    $cyber = User::factory()->cyber()->create();

    cyberActivity($cyber, SecurityActivityType::AccessReview, '2026-10-10', '2026-10-09 10:00');
    cyberActivity($cyber, SecurityActivityType::Monitoring, '2026-10-15', '2026-10-14 10:00');
    cyberActivity($cyber, SecurityActivityType::Monitoring, '2026-10-15', '2026-10-20 10:00');
    cyberActivity($cyber, SecurityActivityType::BackupRecovery, '2026-10-20', '2026-10-20 16:00');
    cyberActivity($cyber, SecurityActivityType::DataProtection, '2026-10-20', '2026-10-19 16:00');
    cyberActivity($cyber, SecurityActivityType::InfrastructureAudit, '2026-10-25', '2026-10-24 11:00');
    cyberActivity($cyber, SecurityActivityType::Reporting, '2026-10-31', '2026-10-30 11:00');
    cyberActivity($cyber, SecurityActivityType::Awareness, '2026-10-28', '2026-10-28 14:00');

    // Critical: ditemukan Senin 09:00, dieskalasi 09:30 (SLA 1 jam) → sesuai.
    SecurityFinding::factory()->create([
        'reported_by' => $cyber->id,
        'severity' => SecuritySeverity::Critical,
        'found_at' => '2026-10-05 09:00',
        'created_at' => '2026-10-05 09:30',
    ]);

    $result = app(KpiCalculator::class)->cyber($cyber, ...cyberOctober())->toArray();
    $indicators = cyberIndicators($result['metrics']);

    expect($indicators['access_management']['points'])->toEqual(10)
        ->and($indicators['security_monitoring']['realization'])->toEqual(50)
        ->and($indicators['security_monitoring']['points'])->toEqual(5)
        // Target 95%: realisasi 100% tetap dibatasi bobot.
        ->and($indicators['data_protection']['points'])->toEqual(10)
        ->and($indicators['security_awareness']['points'])->toEqual(5)
        ->and($indicators['vulnerability_management']['points'])->toEqual(15)
        ->and($indicators['application_security']['points'])->toBeNull()
        ->and($indicators['incident_response']['points'])->toBeNull()
        ->and($result['metrics']['active_weight'])->toEqual(75)
        ->and($result['metrics']['total_points'])->toEqual(70)
        // 70 ÷ 75 × 100
        ->and($result['final_score'])->toBe(93.3)
        ->and($result['grade']['value'])->toBe('very_good')
        ->and($result['provisional'])->toBeTrue();
});

it('eskalasi melewati SLA respons dihitung terlambat', function (): void {
    $cyber = User::factory()->cyber()->create();

    // High: SLA 4 jam kerja; ditemukan Selasa 09:00, dieskalasi 15:00 (6 jam kerja).
    SecurityFinding::factory()->create([
        'reported_by' => $cyber->id,
        'severity' => SecuritySeverity::High,
        'found_at' => '2026-10-06 09:00',
        'created_at' => '2026-10-06 15:00',
    ]);
    SecurityFinding::factory()->create([
        'reported_by' => $cyber->id,
        'severity' => SecuritySeverity::High,
        'found_at' => '2026-10-07 09:00',
        'created_at' => '2026-10-07 10:00',
    ]);

    $indicator = cyberIndicators(app(KpiCalculator::class)->cyber($cyber, ...cyberOctober())->toArray()['metrics'])['vulnerability_management'];

    // 50% ÷ target 95% × 15
    expect($indicator['achieved'])->toBe(1)
        ->and($indicator['decided'])->toBe(2)
        ->and($indicator['points'])->toEqual(7.89);
});

it('insiden yang belum dieskalasi dan masih dalam SLA dihitung pending', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-03 09:30', 'Asia/Jakarta'));
    $cyber = User::factory()->cyber()->create();

    SecurityIncident::factory()->create([
        'reported_by' => $cyber->id,
        'severity' => SecuritySeverity::High,
        'detected_at' => '2026-11-03 09:00',
    ]);

    $result = app(KpiCalculator::class)
        ->cyber($cyber, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'))
        ->toArray();
    $indicator = cyberIndicators($result['metrics'])['incident_response'];

    expect($indicator['pending'])->toBe(1)
        ->and($indicator['points'])->toBeNull()
        ->and($result['provisional'])->toBeTrue();
});

it('aktivitas yang ditandai N/A tidak dihitung dan aktivitas lewat tempo dihitung terlambat', function (): void {
    $cyber = User::factory()->cyber()->create();

    SecurityActivity::factory()->cancelled()->create([
        'type' => SecurityActivityType::BackupRecovery,
        'assignee_id' => $cyber->id,
        'due_date' => '2026-10-10',
    ]);
    cyberActivity($cyber, SecurityActivityType::AccessReview, '2026-10-10', null);

    $indicators = cyberIndicators(app(KpiCalculator::class)->cyber($cyber, ...cyberOctober())->toArray()['metrics']);

    expect($indicators['backup_recovery']['points'])->toBeNull()
        ->and($indicators['access_management']['decided'])->toBe(1)
        ->and($indicators['access_management']['points'])->toEqual(0);
});

it('target security awareness mengikuti panjang rentang (1 edukasi per bulan)', function (): void {
    $cyber = User::factory()->cyber()->create();

    cyberActivity($cyber, SecurityActivityType::Awareness, '2026-09-20', '2026-09-20 10:00');
    cyberActivity($cyber, SecurityActivityType::Awareness, '2026-10-20', '2026-10-20 10:00');

    $result = app(KpiCalculator::class)
        ->cyber($cyber, CarbonImmutable::parse('2026-08-01'), CarbonImmutable::parse('2026-10-31'))
        ->toArray();
    $awareness = cyberIndicators($result['metrics'])['security_awareness'];

    // 2 edukasi dari 3 yang diharapkan → 66,7% × 5
    expect($awareness['expected'])->toEqual(3)
        ->and($awareness['points'])->toEqual(3.33)
        ->and($result['metrics']['active_weight'])->toEqual(5)
        ->and($result['final_score'])->toBe(66.7);
});

it('KPI tim memuat Cyber Security bersama Programmer dan QA', function (): void {
    $cyber = User::factory()->cyber()->create();

    $rows = collect(app(KpiCalculator::class)->team(...cyberOctober()));

    expect($rows->first(fn ($row): bool => $row->userId === $cyber->id)?->role)->toBe(Role::Cyber);
});

it('KPI Cyber Security hanya dibuka Manager, bukan oleh Cyber sendiri', function (): void {
    $cyber = User::factory()->cyber()->create();
    $url = "/kpi/{$cyber->id}?start=2026-10-01&end=2026-10-31";

    $this->actingAs($cyber)->get($url)->assertForbidden();
    $this->actingAs($cyber)->get('/kpi')->assertForbidden();
    $this->actingAs(manager())->get($url)->assertOk();
});
