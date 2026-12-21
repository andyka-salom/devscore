import {
    BadgeCheck,
    CalendarCheck,
    ShieldAlert,
    Rocket,
    Siren,
    ChartColumnBig,
    ClipboardCheck,
    ClipboardList,
    FolderKanban,
    Hand,
    House,
    Lightbulb,
    ListTodo,
    Settings,
    ShieldCheck,
    Bug,
    BugPlay,
    CheckSquare,
    UserCog,
    type LucideIcon,
} from 'lucide-react';

import type { NavAccess } from '@/types';

export interface NavItem {
    title: string;
    href: string;
    icon: LucideIcon;
    /**
     * Kunci shared prop `nav`. Item disembunyikan bila nilainya null/false (tidak berwenang);
     * nilai angka ditampilkan sebagai badge.
     */
    accessKey?: keyof NavAccess;
}

export interface NavSection {
    title: string;
    items: NavItem[];
}

export const navigation: NavSection[] = [
    {
        title: 'Menu',
        items: [
            { title: 'Beranda', href: '/', icon: House },
            { title: 'Project', href: '/projects', icon: FolderKanban },
            { title: 'Semua Item', href: '/items', icon: ListTodo },
            { title: 'Task List', href: '/items?type=task', icon: CheckSquare },
            { title: 'Bug List', href: '/items?type=bug', icon: Bug },
            { title: 'Test Case', href: '/test-cases', icon: ClipboardList },
                    { title: 'Permintaan Fitur', href: '/feature-requests', icon: Lightbulb, accessKey: 'featureRequests' },
            { title: 'Temuan Bug', href: '/bug-reports', icon: BugPlay, accessKey: 'bugReports' },
        ],
    },
    {
        title: 'Antrian',
        items: [
            { title: 'Need Approval', href: '/need-approval', icon: BadgeCheck, accessKey: 'needApproval' },
            { title: 'Task Tersedia', href: '/items/available', icon: Hand, accessKey: 'available' },
            { title: 'Antrian QA', href: '/qa', icon: ClipboardCheck, accessKey: 'qa' },
            { title: 'Approval', href: '/approval', icon: ShieldCheck, accessKey: 'approval' },
        ],
    },
    {
        title: 'Keamanan',
        items: [
            {
                title: 'Temuan Kerentanan',
                href: '/security/findings',
                icon: ShieldAlert,
                accessKey: 'securityFindings',
            },
            { title: 'Insiden', href: '/security/incidents', icon: Siren, accessKey: 'securityIncidents' },
            {
                title: 'Security Clearance',
                href: '/security/reviews',
                icon: Rocket,
                accessKey: 'securityReviews',
            },
            {
                title: 'Aktivitas Rutin',
                href: '/security/activities',
                icon: CalendarCheck,
                accessKey: 'securityActivities',
            },
        ],
    },
    {
        title: 'Kinerja',
        items: [{ title: 'KPI', href: '/kpi', icon: ChartColumnBig, accessKey: 'kpi' }],
    },
    {
        title: 'Admin',
        items: [
            { title: 'Manajemen User', href: '/users', icon: UserCog, accessKey: 'users' },
            { title: 'Pengaturan', href: '/settings', icon: Settings, accessKey: 'settings' },
        ],
    },
];

export function isAllowed(item: NavItem, access: NavAccess | null): boolean {
    if (!item.accessKey) return true;

    const value = access?.[item.accessKey];

    return value !== null && value !== undefined && value !== false;
}

export function badgeCount(item: NavItem, access: NavAccess | null): number | null {
    const value = item.accessKey ? access?.[item.accessKey] : null;

    return typeof value === 'number' ? value : null;
}
