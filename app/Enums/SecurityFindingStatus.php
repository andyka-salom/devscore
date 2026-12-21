<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status temuan kerentanan. Hanya berubah lewat action di App\Actions\Security\Findings.
 *
 * pending → (Manager) in_progress [item bug dibuat] | rejected
 * in_progress → (Cyber, retest) closed | in_progress [retest gagal, item bug lanjutan dibuat]
 */
enum SecurityFindingStatus: string implements HasLabel
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Closed = 'closed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Manager',
            self::InProgress => 'Dalam Perbaikan',
            self::Closed => 'Closed',
            self::Rejected => 'Ditolak',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::InProgress;
    }
}
