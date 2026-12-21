<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string implements HasLabel
{
    case Programmer = 'programmer';
    case Qa = 'qa';
    case Manager = 'manager';
    case Admin = 'admin';
    case Chief = 'chief';
    case Designer = 'designer';
    case Cyber = 'cyber';

    public function label(): string
    {
        return match ($this) {
            self::Programmer => 'Programmer',
            self::Qa => 'QA',
            self::Manager => 'Manager',
            self::Admin => 'Administrator',
            self::Chief => 'Chief',
            self::Designer => 'UI/UX Designer',
            self::Cyber => 'Cyber Security',
        };
    }
}
