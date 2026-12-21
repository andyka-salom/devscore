<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kunci pengaturan di tabel `settings` beserta nilai awalnya (dipakai seeder).
 */
enum SettingKey: string
{
    case DifficultyPoints = 'difficulty_points';
    case ReopenWindowDays = 'reopen_window_days';
    case SelfAssignEnabled = 'self_assign_enabled';
    case DailyTargetPoints = 'daily_target_points';
    case ProgrammerWeights = 'programmer_weights';
    case QualityScores = 'quality_scores';
    case QaMonthlyThroughputTarget = 'qa_monthly_throughput_target';
    case QaReviewTargetHours = 'qa_review_target_hours';
    case QaWeights = 'qa_weights';
    case WorkStart = 'work_start';
    case WorkEnd = 'work_end';
    case WorkStartSaturday = 'work_start_saturday';
    case WorkEndSaturday = 'work_end_saturday';
    case WorkDays = 'work_days';
    case CyberIndicators = 'cyber_indicators';
    case CyberResponseHours = 'cyber_response_hours';
    case CyberFixDays = 'cyber_fix_days';
    case CyberRetestHours = 'cyber_retest_hours';

    public function defaultValue(): mixed
    {
        return match ($this) {
            // Poin task = difficulty.
            self::DifficultyPoints => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5],
            self::ReopenWindowDays => 30,
            self::SelfAssignEnabled => true,
            // Target bulanan = target per hari x hari kerja efektif.
            self::DailyTargetPoints => 5,
            self::ProgrammerWeights => ['productivity' => 0.4, 'timeliness' => 0.3, 'quality' => 0.3],
            // Skor kualitas per kategori bug terberat pada testing pertama (QaFinding).
            self::QualityScores => ['none' => 100, 'minor' => 85, 'major' => 60, 'critical' => 0],
            self::QaMonthlyThroughputTarget => 40,
            self::QaReviewTargetHours => 8,
            self::QaWeights => ['throughput' => 0.3, 'speed' => 0.3, 'accuracy' => 0.4],
            self::WorkStart => '08:00',
            self::WorkEnd => '17:00',
            self::WorkStartSaturday => '08:30',
            self::WorkEndSaturday => '13:00',
            // ISO-8601: 1 = Senin ... 7 = Minggu
            self::WorkDays => [1, 2, 3, 4, 5],
            // KPI Cyber Security (Pedoman BAB 03): bobot poin (total 100) & target per indikator.
            // Target persen untuk indikator rasio; security_awareness = jumlah edukasi per bulan.
            self::CyberIndicators => [
                'application_security' => ['weight' => 15, 'target' => 100],
                'vulnerability_management' => ['weight' => 15, 'target' => 95],
                'access_management' => ['weight' => 10, 'target' => 100],
                'security_monitoring' => ['weight' => 10, 'target' => 100],
                'incident_response' => ['weight' => 10, 'target' => 95],
                'backup_recovery' => ['weight' => 10, 'target' => 100],
                'data_protection' => ['weight' => 10, 'target' => 95],
                'infrastructure_security' => ['weight' => 10, 'target' => 100],
                'security_awareness' => ['weight' => 5, 'target' => 1],
                'security_reporting' => ['weight' => 5, 'target' => 100],
            ],
            // SLA respons (jam kerja) sejak temuan/insiden terdeteksi hingga dieskalasi (SOP-CS-002).
            self::CyberResponseHours => ['critical' => 1, 'high' => 4, 'medium' => 9, 'low' => 18],
            // SLA perbaikan (hari kalender) sejak ditemukan; KPI bersama, dilaporkan terpisah.
            self::CyberFixDays => ['critical' => 3, 'high' => 7, 'medium' => 14, 'low' => 30],
            // Retest paling lambat 1 hari kerja setelah perbaikan siap (item bug selesai).
            self::CyberRetestHours => 9,
        };
    }
}
