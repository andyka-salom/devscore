<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * 10 indikator KPI Cyber Security (Pedoman BAB 03). Bobot & target dibaca dari setting `cyber_indicators`.
 */
enum CyberIndicator: string implements HasLabel
{
    case ApplicationSecurity = 'application_security';
    case VulnerabilityManagement = 'vulnerability_management';
    case AccessManagement = 'access_management';
    case SecurityMonitoring = 'security_monitoring';
    case IncidentResponse = 'incident_response';
    case BackupRecovery = 'backup_recovery';
    case DataProtection = 'data_protection';
    case InfrastructureSecurity = 'infrastructure_security';
    case SecurityAwareness = 'security_awareness';
    case SecurityReporting = 'security_reporting';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationSecurity => 'Application Security',
            self::VulnerabilityManagement => 'Vulnerability Management',
            self::AccessManagement => 'Access Management',
            self::SecurityMonitoring => 'Security Monitoring',
            self::IncidentResponse => 'Incident Response',
            self::BackupRecovery => 'Backup & Recovery',
            self::DataProtection => 'Data Protection',
            self::InfrastructureSecurity => 'Infrastructure Security',
            self::SecurityAwareness => 'Security Awareness',
            self::SecurityReporting => 'Security Reporting',
        };
    }

    /** Definisi realisasi singkat untuk ditampilkan di halaman KPI. */
    public function definition(): string
    {
        return match ($this) {
            self::ApplicationSecurity => 'Release berisiko yang dinilai sebelum go-live ÷ release berisiko yang wajib dinilai',
            self::VulnerabilityManagement => 'Eskalasi & retest temuan yang sesuai SLA ÷ tindakan jatuh tempo',
            self::AccessManagement => 'Review akses selesai sesuai jadwal ÷ review terjadwal',
            self::SecurityMonitoring => 'Pemeriksaan log/alert selesai sesuai jadwal ÷ pemeriksaan terjadwal',
            self::IncidentResponse => 'Insiden dieskalasi sesuai SLA ÷ insiden yang membutuhkan respons',
            self::BackupRecovery => 'Verifikasi & restore test selesai sesuai jadwal ÷ aktivitas terjadwal',
            self::DataProtection => 'Kontrol data protection selesai sesuai jadwal ÷ kontrol jatuh tempo',
            self::InfrastructureSecurity => 'Audit aset prioritas selesai sesuai jadwal ÷ audit terjadwal',
            self::SecurityAwareness => 'Jumlah edukasi yang diberikan & terdokumentasi',
            self::SecurityReporting => 'Laporan tepat waktu ÷ laporan yang dijadwalkan',
        };
    }

    /** Indikator berbasis jumlah (target = jumlah per bulan), bukan persentase. */
    public function isCount(): bool
    {
        return $this === self::SecurityAwareness;
    }
}
