<?php

declare(strict_types=1);

namespace App\Enums;

enum RetestResult: string implements HasLabel
{
    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Lulus retest',
            self::Failed => 'Gagal retest',
        };
    }
}
