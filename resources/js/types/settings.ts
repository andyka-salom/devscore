import type { QaFinding } from '@/types/item';
import type { CyberIndicatorKey } from '@/types/kpi';
import type { SecuritySeverity } from '@/types/security';

export interface KpiSettings {
    difficulty_points: Record<'1' | '2' | '3' | '4' | '5', number>;
    reopen_window_days: number;
    self_assign_enabled: boolean;
    daily_target_points: number;
    programmer_weights: { productivity: number; timeliness: number; quality: number };
    quality_scores: Record<QaFinding, number>;
    qa_monthly_throughput_target: number;
    qa_review_target_hours: number;
    qa_weights: { throughput: number; speed: number; accuracy: number };
    work_start: string;
    work_end: string;
    work_start_saturday: string;
    work_end_saturday: string;
    work_days: number[];
    cyber_indicators: Record<CyberIndicatorKey, { weight: number; target: number }>;
    cyber_response_hours: Record<SecuritySeverity, number>;
    cyber_fix_days: Record<SecuritySeverity, number>;
    cyber_retest_hours: number;
}

export interface Holiday {
    id: number;
    date: string;
    name: string;
}

export interface SettingsPageProps {
    settings: KpiSettings;
    holidays: Holiday[];
    can: { manage: boolean };
}
