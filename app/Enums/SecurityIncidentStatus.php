<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tahap penanganan insiden (SOP-CS-004), berurutan:
 * detected → escalated → contained → recovered → closed (post-mortem selesai).
 */
enum SecurityIncidentStatus: string implements HasLabel
{
    case Detected = 'detected';
    case Escalated = 'escalated';
    case Contained = 'contained';
    case Recovered = 'recovered';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Detected => 'Terdeteksi',
            self::Escalated => 'Dieskalasi',
            self::Contained => 'Dikendalikan',
            self::Recovered => 'Dipulihkan',
            self::Closed => 'Ditutup',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Detected => self::Escalated,
            self::Escalated => self::Contained,
            self::Contained => self::Recovered,
            self::Recovered => self::Closed,
            self::Closed => null,
        };
    }

    /** Label tombol untuk maju ke tahap ini. */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Detected => 'Catat Deteksi',
            self::Escalated => 'Eskalasi',
            self::Contained => 'Tandai Dikendalikan',
            self::Recovered => 'Tandai Dipulihkan',
            self::Closed => 'Tutup dengan Post-mortem',
        };
    }

    /** Kolom timestamp yang diisi saat insiden masuk tahap ini. */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Detected => null,
            self::Escalated => 'escalated_at',
            self::Contained => 'contained_at',
            self::Recovered => 'recovered_at',
            self::Closed => 'closed_at',
        };
    }
}
