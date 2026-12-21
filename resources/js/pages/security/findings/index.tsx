import { Link } from '@inertiajs/react';
import { AlertOctagon, Plus } from 'lucide-react';

import { DataTable, type DataTableColumn } from '@/components/data-table';
import { Pagination } from '@/components/pagination';
import { SegmentedTabs } from '@/components/segmented-tabs';
import { FINDING_STATUS_TONE, SEVERITY_TONE, SlaBadge } from '@/components/security/security-parts';
import { Badge } from '@/components/ui/badge';
import { buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Select } from '@/components/ui/select';
import { useQueryFilters } from '@/hooks/use-query-filters';
import AppLayout from '@/layouts/app-layout';
import { withBack } from '@/lib/back-url';
import { formatDate } from '@/lib/format';
import type { FindingIndexPageProps, SecurityFinding, SecurityFindingStatus } from '@/types/security';

export default function FindingIndex({ findings, filters, counts, open_critical, options, can }: FindingIndexPageProps) {
    const updateFilters = useQueryFilters(filters);

    const columns: DataTableColumn<SecurityFinding>[] = [
        {
            id: 'title',
            header: 'Temuan',
            cell: (row) => (
                <div className="leading-tight">
                    <Link
                        href={withBack(`/security/findings/${row.id}`)}
                        className="hover:text-primary line-clamp-1 font-medium hover:underline"
                    >
                        {row.title}
                    </Link>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        {row.project.code}
                        {row.system ? ` · ${row.system}` : ''} · ditemukan {formatDate(row.found_at)} · oleh{' '}
                        {row.reporter}
                    </p>
                    {row.blocker && <p className="mt-1 line-clamp-1 text-xs text-amber-700">Blocker: {row.blocker}</p>}
                </div>
            ),
        },
        {
            id: 'severity',
            header: 'Severity',
            headerClassName: 'w-28',
            cell: (row) => <Badge tone={SEVERITY_TONE[row.severity.value]}>{row.severity.label}</Badge>,
        },
        {
            id: 'status',
            header: 'Status',
            headerClassName: 'w-56',
            cell: (row) => (
                <div className="space-y-1">
                    <Badge tone={FINDING_STATUS_TONE[row.status.value]}>{row.status.label}</Badge>
                    {row.ready_for_retest && <p className="text-xs font-medium text-indigo-700">Siap retest</p>}
                    {row.item && (
                        <Link href={row.item.url} className="text-primary block text-xs hover:underline">
                            Bug {row.item.code} · {row.item.status.label}
                        </Link>
                    )}
                </div>
            ),
        },
        {
            id: 'sla',
            header: 'SLA',
            headerClassName: 'w-64',
            cell: (row) => (
                <div className="space-y-1">
                    <SlaBadge sla={row.response} />
                    <p className={row.overdue ? 'text-xs font-medium text-red-600' : 'text-muted-foreground text-xs'}>
                        Batas perbaikan {formatDate(row.fix_due_at)}
                        {row.overdue ? ' (lewat)' : ''}
                    </p>
                </div>
            ),
        },
    ];

    return (
        <AppLayout
            title="Temuan Kerentanan"
            subtitle="Vulnerability tracker Cyber Security"
            actions={
                can.create && (
                    <Link href="/security/findings/create" className={buttonVariants()}>
                        <Plus /> Catat Temuan
                    </Link>
                )
            }
        >
            {open_critical > 0 && (
                <div className="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <AlertOctagon className="size-4" />
                    {open_critical} temuan Critical masih open. Critical yang belum ditangani menjadi blocker go-live.
                </div>
            )}
            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Temuan Kerentanan</CardTitle>
                        <CardDescription>
                            Temuan yang disetujui Manager menjadi item bug perbaikan. Temuan tetap open sampai retest
                            Cyber Security berhasil.
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Select
                            className="w-40"
                            options={options.severities}
                            value={filters.severity ?? ''}
                            onValueChange={(value) => updateFilters({ severity: value })}
                            placeholder="Semua severity"
                        />
                        <SegmentedTabs<'all' | SecurityFindingStatus>
                            value={filters.status ?? 'all'}
                            onChange={(value) => updateFilters({ status: value === 'all' ? null : value })}
                            tabs={[
                                { value: 'all', label: 'Semua' },
                                { value: 'pending', label: 'Menunggu', count: counts.pending },
                                { value: 'in_progress', label: 'Perbaikan', count: counts.in_progress },
                                { value: 'closed', label: 'Closed' },
                                { value: 'rejected', label: 'Ditolak' },
                            ]}
                        />
                    </div>
                </CardHeader>
                <CardContent>
                    <DataTable
                        columns={columns}
                        rows={findings.data}
                        getRowKey={(row) => row.id}
                        numberFrom={findings.meta.from}
                        emptyMessage="Belum ada temuan kerentanan."
                    />
                    <Pagination paginator={findings} />
                </CardContent>
            </Card>
        </AppLayout>
    );
}
