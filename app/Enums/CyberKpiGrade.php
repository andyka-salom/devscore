<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kategori penilaian KPI Cyber Security (Pedoman BAB 03), berbeda dari KpiGrade Programmer/QA.
 */
enum CyberKpiGrade: string implements HasLabel
{
    case Excellent = 'excellent';
    case VeryGood = 'very_good';
    case Good = 'good';
    case NeedsImprovement = 'needs_improvement';
    case Unsatisfactory = 'unsatisfactory';

    public static function fromScore(?float $score): ?self
    {
        return match (true) {
            $score === null => null,
            $score >= 95 => self::Excellent,
            $score >= 90 => self::VeryGood,
            $score >= 80 => self::Good,
            $score >= 70 => self::NeedsImprovement,
            default => self::Unsatisfactory,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Excellent => 'Excellent',
            self::VeryGood => 'Very Good',
            self::Good => 'Good',
            self::NeedsImprovement => 'Needs Improvement',
            self::Unsatisfactory => 'Unsatisfactory',
        };
    }
}
