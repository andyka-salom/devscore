<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Security clearance release (SOP-CS-001). Keputusan go-live tetap di IT Management;
 * Cyber Security memberi rekomendasi clearance atau menyatakan blocker.
 */
enum SecurityReviewStatus: string implements HasLabel
{
    case Requested = 'requested';
    case Cleared = 'cleared';
    case Conditional = 'conditional';
    case Blocked = 'blocked';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu Review',
            self::Cleared => 'Clear',
            self::Conditional => 'Clear dengan Syarat',
            self::Blocked => 'Blocker Go-Live',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return list<self> */
    public static function decisions(): array
    {
        return [self::Cleared, self::Conditional, self::Blocked];
    }
}
