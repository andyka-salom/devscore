import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import { DataTable, type DataTableColumn } from '@/components/data-table';
import { Pagination } from '@/components/pagination';
import { SegmentedTabs } from '@/components/segmented-tabs';
import { INCIDENT_STATUS_TONE, SEVERITY_TONE, SlaBadge } from '@/components/security/security-parts';
import { Badge } from '@/components/ui/badge';
import { buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useQueryFilters } from '@/hooks/use-query-filters';
import AppLayout from '@/layouts/app-layout';
import { withBack } from '@/lib/back-url';
import { formatDateTime } from '@/lib/format';
import type { IncidentIndexPageProps, SecurityIncident } from '@/types/security';

export default function IncidentIndex({ incidents, filters, counts, can }: IncidentIndexPageProps) {
    const updateFilters = useQueryFilters(filters);

    const columns: DataTableColumn<SecurityIncident>[] = [
        {
            id: 'title',
            header: 'Insiden',
            cell: (row) => (
                <div className="leading-tight">
                    <Link
                        href={withBack(`/security/incidents/${row.id}`)}
                        className="hover:text-primary line-clamp-1 font-medium hover:underline"
                    >
                        {row.title}
                    </Link>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        {row.affected_systems ?? row.project?.name ?? 'Aset internal'} · terdeteksi{' '}
                        {formatDateTime(row.detected_at)}
                        {row.source ? ` · ${row.source}` : ''}
                    </p>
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
            header: 'Tahap',
            headerClassName: 'w-36',
            cell: (row) => <Badge tone={INCIDENT_STATUS_TONE[row.status.value]}>{row.status.label}</Badge>,
        },
        {
            id: 'sla',
            header: 'SLA eskalasi',
            headerClassName: 'w-72',
            cell: (row) => <SlaBadge sla={row.response} label="Eskalasi" />,
        },
    ];

    return (
        <AppLayout
            title="Insiden Keamanan"
            subtitle="Incident response (SOP-CS-004)"
            actions={
                can.create && (
                    <Link href="/security/incidents/create" className={buttonVariants()}>
                        <Plus /> Catat Insiden
                    </Link>
                )
            }
        >
            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Insiden Keamanan</CardTitle>
                        <CardDescription>
                            Detection → Eskalasi → Containment → Recovery → Post-mortem. Insiden kritis tidak menunggu
                            laporan berkala; jangan mematikan POS/ERP sepihak.
                        </CardDescription>
                    </div>
                    <SegmentedTabs<'open' | 'closed'>
                        value={filters.state}
                        onChange={(value) => updateFilters({ state: value === 'open' ? undefined : value })}
                        tabs={[
                            { value: 'open', label: 'Aktif', count: counts.open },
                            { value: 'closed', label: 'Ditutup', count: counts.closed },
                        ]}
                    />
                </CardHeader>
                <CardContent>
                    <DataTable
                        columns={columns}
                        rows={incidents.data}
                        getRowKey={(row) => row.id}
                        numberFrom={incidents.meta.from}
                        emptyMessage="Tidak ada insiden."
                    />
                    <Pagination paginator={incidents} />
                </CardContent>
            </Card>
        </AppLayout>
    );
}
