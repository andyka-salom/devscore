<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Jenis aktivitas rutin Cyber Security (Pedoman BAB 05). Setiap jenis menjadi dasar satu indikator KPI.
 */
enum SecurityActivityType: string implements HasLabel
{
    case AccessReview = 'access_review';
    case Monitoring = 'monitoring';
    case BackupRecovery = 'backup_recovery';
    case DataProtection = 'data_protection';
    case InfrastructureAudit = 'infrastructure_audit';
    case Awareness = 'awareness';
    case Reporting = 'reporting';

    public function label(): string
    {
        return match ($this) {
            self::AccessReview => 'Review Akses',
            self::Monitoring => 'Monitoring Log/Alert',
            self::BackupRecovery => 'Verifikasi Backup & Restore',
            self::DataProtection => 'Kontrol Data Protection',
            self::InfrastructureAudit => 'Audit Infrastruktur',
            self::Awareness => 'Security Awareness',
            self::Reporting => 'Laporan Keamanan',
        };
    }

    public function indicator(): CyberIndicator
    {
        return match ($this) {
            self::AccessReview => CyberIndicator::AccessManagement,
            self::Monitoring => CyberIndicator::SecurityMonitoring,
            self::BackupRecovery => CyberIndicator::BackupRecovery,
            self::DataProtection => CyberIndicator::DataProtection,
            self::InfrastructureAudit => CyberIndicator::InfrastructureSecurity,
            self::Awareness => CyberIndicator::SecurityAwareness,
            self::Reporting => CyberIndicator::SecurityReporting,
        };
    }
}
