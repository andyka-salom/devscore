<?php

declare(strict_types=1);

namespace App\Enums;

enum SecurityActivityStatus: string implements HasLabel
{
    case Scheduled = 'scheduled';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Done => 'Selesai',
            self::Cancelled => 'Dibatalkan (N/A)',
        };
    }
}
