import type { EnumOption, ItemStatus, Paginated, SelectOption } from '@/types';

export type SecuritySeverity = 'critical' | 'high' | 'medium' | 'low';
export type SecurityFindingStatus = 'pending' | 'in_progress' | 'closed' | 'rejected';
export type RetestResult = 'passed' | 'failed';
export type SecurityIncidentStatus = 'detected' | 'escalated' | 'contained' | 'recovered' | 'closed';
export type SecurityReviewStatus = 'requested' | 'cleared' | 'conditional' | 'blocked' | 'cancelled';
export type SecurityActivityStatus = 'scheduled' | 'done' | 'cancelled';
export type SecurityActivityType =
    | 'access_review'
    | 'monitoring'
    | 'backup_recovery'
    | 'data_protection'
    | 'infrastructure_audit'
    | 'awareness'
    | 'reporting';

/** Status tindakan terhadap SLA (App\Services\Security\SecuritySla). */
export type SlaState = 'on_time' | 'late' | 'pending';

/** App\Services\Security\EvidenceStore::links() */
export interface EvidenceLink {
    name: string;
    url: string;
    is_image: boolean;
}

export interface SlaInfo {
    hours: number | null;
    limit_hours: number;
    state: SlaState;
}

export interface FindingRetest {
    id: number;
    result: EnumOption<RetestResult>;
    notes: string;
    retester: string;
    ready_at: string | null;
    created_at: string | null;
    on_time: boolean | null;
    evidence: EvidenceLink[];
}

/** App\Http\Resources\Security\SecurityFindingResource */
export interface SecurityFinding {
    id: number;
    title: string;
    system: string | null;
    severity: EnumOption<SecuritySeverity>;
    status: EnumOption<SecurityFindingStatus>;
    project: { id: number; code: string; name: string };
    reporter: string;
    description: string | null;
    business_impact: string | null;
    steps_to_reproduce: string | null;
    recommendation: string;
    blocker: string | null;
    found_at: string;
    reported_at: string;
    response: SlaInfo;
    fix_due_at: string;
    overdue: boolean;
    reviewer: string | null;
    review_note: string | null;
    reviewed_at: string | null;
    item: { code: string; url: string; status: EnumOption<ItemStatus> } | null;
    ready_for_retest: boolean;
    retest_count: number;
    closed_at: string | null;
    evidence: EvidenceLink[];
    retests?: FindingRetest[];
    can: { review: boolean; retest: boolean; update_blocker: boolean };
}

export interface FindingIndexPageProps {
    findings: Paginated<SecurityFinding>;
    filters: { status: SecurityFindingStatus | null; severity: SecuritySeverity | null };
    counts: Record<'all' | SecurityFindingStatus, number>;
    open_critical: number;
    options: { severities: SelectOption<SecuritySeverity>[] };
    can: { create: boolean };
}

export interface FindingFormData {
    project_id: number | '';
    title: string;
    system: string;
    severity: SecuritySeverity;
    description: string;
    business_impact: string;
    steps_to_reproduce: string;
    recommendation: string;
    found_at: string;
    evidence: File[];
}

export interface FindingFormPageProps {
    options: { projects: SelectOption<number>[]; severities: SelectOption<SecuritySeverity>[] };
    defaults: { project_id: number | null };
    max_files: number;
}

export interface FindingShowPageProps {
    finding: SecurityFinding;
    options: { retest_results: SelectOption<RetestResult>[] };
    max_files: number;
}

export interface IncidentUpdate {
    id: number;
    status: EnumOption<SecurityIncidentStatus>;
    note: string;
    user: string;
    created_at: string | null;
    evidence: EvidenceLink[];
}

/** App\Http\Resources\Security\SecurityIncidentResource */
export interface SecurityIncident {
    id: number;
    title: string;
    severity: EnumOption<SecuritySeverity>;
    status: EnumOption<SecurityIncidentStatus>;
    project: { code: string; name: string } | null;
    reporter: string;
    source: string | null;
    affected_systems: string | null;
    description: string;
    impact: string | null;
    root_cause: string | null;
    prevention: string | null;
    detected_at: string;
    escalated_at: string | null;
    contained_at: string | null;
    recovered_at: string | null;
    closed_at: string | null;
    response: SlaInfo;
    evidence: EvidenceLink[];
    updates?: IncidentUpdate[];
    next: { value: SecurityIncidentStatus; label: string; requires_postmortem: boolean } | null;
    can: { advance: boolean };
}

export interface IncidentIndexPageProps {
    incidents: Paginated<SecurityIncident>;
    filters: { state: 'open' | 'closed' };
    counts: { open: number; closed: number };
    can: { create: boolean };
}

export interface IncidentFormData {
    project_id: number | '';
    title: string;
    severity: SecuritySeverity;
    source: string;
    affected_systems: string;
    description: string;
    impact: string;
    detected_at: string;
    evidence: File[];
}

export interface IncidentFormPageProps {
    options: { projects: SelectOption<number>[]; severities: SelectOption<SecuritySeverity>[] };
    max_files: number;
}

export interface IncidentShowPageProps {
    incident: SecurityIncident;
    max_files: number;
}

/** App\Http\Resources\Security\SecurityReviewResource */
export interface SecurityReview {
    id: number;
    title: string;
    scope: string | null;
    go_live_date: string;
    is_risky: boolean;
    status: EnumOption<SecurityReviewStatus>;
    project: { code: string; name: string };
    requester: string;
    reviewer: string | null;
    decided_at: string | null;
    decision_note: string | null;
    cancel_reason: string | null;
    created_at: string | null;
    on_time: boolean | null;
    overdue: boolean;
    evidence: EvidenceLink[];
    can: { decide: boolean; cancel: boolean };
}

export interface ReviewIndexPageProps {
    reviews: Paginated<SecurityReview>;
    filters: { status: SecurityReviewStatus | null };
    counts: { requested: number };
    can: { create: boolean };
}

export interface ReviewFormData {
    project_id: number | '';
    title: string;
    scope: string;
    go_live_date: string;
    is_risky: boolean;
}

export interface ReviewFormPageProps {
    options: { projects: SelectOption<number>[] };
    defaults: { project_id: number | null };
}

export interface ReviewShowPageProps {
    review: SecurityReview;
    options: { decisions: SelectOption<SecurityReviewStatus>[] };
    max_files: number;
}

/** App\Http\Resources\Security\SecurityActivityResource */
export interface SecurityActivity {
    id: number;
    type: EnumOption<SecurityActivityType>;
    title: string;
    description: string | null;
    status: EnumOption<SecurityActivityStatus>;
    project: { code: string; name: string } | null;
    assignee: string;
    due_date: string;
    completed_at: string | null;
    result: string | null;
    on_time: boolean | null;
    overdue: boolean;
    cancelled_by: string | null;
    cancel_reason: string | null;
    evidence: EvidenceLink[];
    can: { complete: boolean; cancel: boolean };
}

export interface ActivityIndexPageProps {
    activities: Paginated<SecurityActivity>;
    filters: { status: SecurityActivityStatus; type: SecurityActivityType | null };
    counts: { scheduled: number; overdue: number };
    options: { types: SelectOption<SecurityActivityType>[] };
    max_files: number;
    can: { create: boolean };
}

export interface ActivityFormData {
    type: SecurityActivityType | '';
    title: string;
    description: string;
    project_id: number | '';
    assignee_id: number | '';
    due_date: string;
}

export interface ActivityFormPageProps {
    options: {
        types: SelectOption<SecurityActivityType>[];
        projects: SelectOption<number>[];
        assignees: SelectOption<number>[];
    };
    defaults: { assignee_id: number | null; type: SecurityActivityType | null };
}
