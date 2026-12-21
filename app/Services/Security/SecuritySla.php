<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Enums\SecuritySeverity;
use App\Enums\SettingKey;
use App\Services\Kpi\WorkingTimeCalculator;
use App\Services\SettingRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Batas SLA Cyber Security (SOP-CS-002) dari tabel settings:
 * - respons: jam kerja sejak terdeteksi hingga dieskalasi (temuan dilaporkan / insiden dieskalasi);
 * - retest: jam kerja sejak perbaikan siap (item bug done) hingga retest;
 * - perbaikan: hari kalender sejak ditemukan.
 *
 * Status tindakan: on_time / late, atau pending bila belum dilakukan dan belum jatuh tempo.
 */
final class SecuritySla
{
    public const string ON_TIME = 'on_time';

    public const string LATE = 'late';

    public const string PENDING = 'pending';

    public function __construct(
        private readonly SettingRepository $settings,
        private readonly WorkingTimeCalculator $workingTime,
    ) {}

    public function responseLimitHours(SecuritySeverity $severity): float
    {
        return (float) ($this->settings->array(SettingKey::CyberResponseHours)[$severity->value] ?? 0);
    }

    public function retestLimitHours(): float
    {
        return $this->settings->float(SettingKey::CyberRetestHours);
    }

    public function fixDueAt(SecuritySeverity $severity, CarbonInterface $foundAt): CarbonImmutable
    {
        $days = (float) ($this->settings->array(SettingKey::CyberFixDays)[$severity->value] ?? 0);

        return CarbonImmutable::instance($foundAt)->addMinutes((int) round($days * 24 * 60));
    }

    public function workingHours(CarbonInterface $start, CarbonInterface $end): float
    {
        return $this->workingTime->workingHoursBetween($start, $end);
    }

    /**
     * Status tindakan yang harus selesai dalam $limitHours jam kerja sejak $start.
     */
    public function state(CarbonInterface $start, ?CarbonInterface $doneAt, float $limitHours, ?CarbonInterface $now = null): string
    {
        if ($doneAt !== null) {
            return $this->workingHours($start, $doneAt) <= $limitHours + 1e-9 ? self::ON_TIME : self::LATE;
        }

        $elapsed = $this->workingHours($start, $now ?? CarbonImmutable::now());

        return $elapsed > $limitHours + 1e-9 ? self::LATE : self::PENDING;
    }

    public function responseState(SecuritySeverity $severity, CarbonInterface $detectedAt, ?CarbonInterface $respondedAt, ?CarbonInterface $now = null): string
    {
        return $this->state($detectedAt, $respondedAt, $this->responseLimitHours($severity), $now);
    }

    public function retestState(CarbonInterface $readyAt, ?CarbonInterface $retestedAt, ?CarbonInterface $now = null): string
    {
        return $this->state($readyAt, $retestedAt, $this->retestLimitHours(), $now);
    }
}
