import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

import { DataTable, type DataTableColumn } from '@/components/data-table';
import { Pagination } from '@/components/pagination';
import { SegmentedTabs } from '@/components/segmented-tabs';
import { REVIEW_STATUS_TONE } from '@/components/security/security-parts';
import { Badge } from '@/components/ui/badge';
import { buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useQueryFilters } from '@/hooks/use-query-filters';
import AppLayout from '@/layouts/app-layout';
import { withBack } from '@/lib/back-url';
import { formatDate } from '@/lib/format';
import type { ReviewIndexPageProps, SecurityReview, SecurityReviewStatus } from '@/types/security';

export default function ReviewIndex({ reviews, filters, counts, can }: ReviewIndexPageProps) {
    const updateFilters = useQueryFilters(filters);

    const columns: DataTableColumn<SecurityReview>[] = [
        {
            id: 'title',
            header: 'Release',
            cell: (row) => (
                <div className="leading-tight">
                    <Link
                        href={withBack(`/security/reviews/${row.id}`)}
                        className="hover:text-primary line-clamp-1 font-medium hover:underline"
                    >
                        {row.title}
                    </Link>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        {row.project.code} · {row.project.name} · diajukan {row.requester}
                    </p>
                </div>
            ),
        },
        {
            id: 'go_live',
            header: 'Go-live',
            headerClassName: 'w-40',
            cell: (row) => (
                <div className="space-y-1 text-sm">
                    <span className={row.overdue ? 'font-medium text-red-600' : undefined}>
                        {formatDate(row.go_live_date)}
                    </span>
                    {row.is_risky && <span className="block text-xs text-amber-700">Berisiko · wajib dinilai</span>}
                </div>
            ),
        },
        {
            id: 'status',
            header: 'Rekomendasi',
            headerClassName: 'w-56',
            cell: (row) => (
                <div className="space-y-1">
                    <Badge tone={REVIEW_STATUS_TONE[row.status.value]}>{row.status.label}</Badge>
                    {row.reviewer && <p className="text-muted-foreground text-xs">oleh {row.reviewer}</p>}
                </div>
            ),
        },
    ];

    return (
        <AppLayout
            title="Security Clearance"
            subtitle="Security assessment sebelum go-live (SOP-CS-001)"
            actions={
                can.create && (
                    <Link href="/security/reviews/create" className={buttonVariants()}>
                        <Plus /> Ajukan Clearance
                    </Link>
                )
            }
        >
            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Security Clearance Release</CardTitle>
                        <CardDescription>
                            Ajukan scope release paling lambat H-5 hari kerja untuk release besar. Cyber Security memberi
                            rekomendasi; keputusan go-live tetap di IT Management.
                        </CardDescription>
                    </div>
                    <SegmentedTabs<'all' | SecurityReviewStatus>
                        value={filters.status ?? 'all'}
                        onChange={(value) => updateFilters({ status: value === 'all' ? null : value })}
                        tabs={[
                            { value: 'all', label: 'Semua' },
                            { value: 'requested', label: 'Menunggu', count: counts.requested },
                            { value: 'cleared', label: 'Clear' },
                            { value: 'conditional', label: 'Bersyarat' },
                            { value: 'blocked', label: 'Blocker' },
                        ]}
                    />
                </CardHeader>
                <CardContent>
                    <DataTable
                        columns={columns}
                        rows={reviews.data}
                        getRowKey={(row) => row.id}
                        numberFrom={reviews.meta.from}
                        emptyMessage="Belum ada permintaan clearance."
                    />
                    <Pagination paginator={reviews} />
                </CardContent>
            </Card>
        </AppLayout>
    );
}
