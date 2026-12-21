<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Severity temuan kerentanan & insiden (Pedoman Cyber Security, SOP-CS-002).
 * Batas SLA respons & perbaikan per severity dibaca dari tabel settings.
 */
enum SecuritySeverity: string implements HasLabel
{
    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Critical',
            self::High => 'High',
            self::Medium => 'Medium',
            self::Low => 'Low',
        };
    }

    /** Prioritas item bug yang dibuat dari temuan ini. */
    public function priority(): Priority
    {
        return match ($this) {
            self::Critical => Priority::Critical,
            self::High => Priority::High,
            self::Medium => Priority::Medium,
            self::Low => Priority::Low,
        };
    }
}
