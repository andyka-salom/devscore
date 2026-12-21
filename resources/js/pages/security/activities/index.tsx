import { Link, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { DataTable, type DataTableColumn } from '@/components/data-table';
import { FormField } from '@/components/form-field';
import { Pagination } from '@/components/pagination';
import { SegmentedTabs } from '@/components/segmented-tabs';
import {
    ACTIVITY_STATUS_TONE,
    ActionErrors,
    EvidenceList,
    EvidencePicker,
    evidenceError,
} from '@/components/security/security-parts';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import { useQueryFilters } from '@/hooks/use-query-filters';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatDateTime } from '@/lib/format';
import type { ActivityIndexPageProps, SecurityActivity, SecurityActivityStatus } from '@/types/security';

type DialogState = { activity: SecurityActivity; mode: 'complete' | 'cancel' } | null;

export default function ActivityIndex({ activities, filters, counts, options, max_files, can }: ActivityIndexPageProps) {
    const updateFilters = useQueryFilters(filters);
    const [dialog, setDialog] = useState<DialogState>(null);

    const columns: DataTableColumn<SecurityActivity>[] = [
        {
            id: 'title',
            header: 'Aktivitas',
            cell: (row) => (
                <div className="leading-tight">
                    <p className="font-medium">{row.title}</p>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        {row.type.label}
                        {row.project ? ` · ${row.project.code}` : ''} · {row.assignee}
                    </p>
                    {row.result && <p className="mt-1 line-clamp-2 text-xs">{row.result}</p>}
                    {row.cancel_reason && (
                        <p className="text-muted-foreground mt-1 text-xs">
                            N/A oleh {row.cancelled_by}: {row.cancel_reason}
                        </p>
                    )}
                    {row.evidence.length > 0 && (
                        <div className="mt-2">
                            <EvidenceList files={row.evidence} />
                        </div>
                    )}
                </div>
            ),
        },
        {
            id: 'due',
            header: 'Jatuh tempo',
            headerClassName: 'w-44',
            cell: (row) => (
                <div className="space-y-1 text-sm">
                    <span className={row.overdue ? 'font-medium text-red-600' : undefined}>
                        {formatDate(row.due_date)}
                    </span>
                    {row.completed_at && (
                        <span className="text-muted-foreground block text-xs">
                            selesai {formatDateTime(row.completed_at)}
                        </span>
                    )}
                </div>
            ),
        },
        {
            id: 'status',
            header: 'Status',
            headerClassName: 'w-36',
            cell: (row) => (
                <div className="space-y-1">
                    <Badge tone={ACTIVITY_STATUS_TONE[row.status.value]}>{row.status.label}</Badge>
                    {row.on_time !== null && (
                        <Badge tone={row.on_time ? 'success' : 'danger'}>{row.on_time ? 'Tepat waktu' : 'Terlambat'}</Badge>
                    )}
                </div>
            ),
        },
        {
            id: 'actions',
            header: <span className="sr-only">Aksi</span>,
            headerClassName: 'w-48',
            cell: (row) => (
                <div className="flex flex-wrap gap-2">
                    {row.can.complete && (
                        <Button size="sm" onClick={() => setDialog({ activity: row, mode: 'complete' })}>
                            Selesai
                        </Button>
                    )}
                    {row.can.cancel && (
                        <Button size="sm" variant="outline" onClick={() => setDialog({ activity: row, mode: 'cancel' })}>
                            Tandai N/A
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout
            title="Aktivitas Rutin"
            subtitle="Work log Cyber Security"
            actions={
                can.create && (
                    <Link href="/security/activities/create" className={buttonVariants()}>
                        <Plus /> Jadwalkan
                    </Link>
                )
            }
        >
            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Aktivitas Rutin</CardTitle>
                        <CardDescription>
                            Review akses, monitoring, backup & restore, data protection, audit infrastruktur, edukasi,
                            dan laporan. Selesai paling lambat pada jatuh tempo dengan bukti; N/A hanya disetujui Manager.
                        </CardDescription>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Select
                            className="w-56"
                            options={options.types}
                            value={filters.type ?? ''}
                            onValueChange={(value) => updateFilters({ type: value })}
                            placeholder="Semua jenis"
                        />
                        <SegmentedTabs<SecurityActivityStatus>
                            value={filters.status}
                            onChange={(value) => updateFilters({ status: value })}
                            tabs={[
                                { value: 'scheduled', label: 'Terjadwal', count: counts.scheduled },
                                { value: 'done', label: 'Selesai' },
                                { value: 'cancelled', label: 'N/A' },
                            ]}
                        />
                    </div>
                </CardHeader>
                <CardContent>
                    {filters.status === 'scheduled' && counts.overdue > 0 && (
                        <p className="mb-3 text-sm text-red-600">{counts.overdue} aktivitas lewat jatuh tempo.</p>
                    )}
                    <DataTable
                        columns={columns}
                        rows={activities.data}
                        getRowKey={(row) => row.id}
                        numberFrom={activities.meta.from}
                        emptyMessage="Tidak ada aktivitas."
                    />
                    <Pagination paginator={activities} />
                </CardContent>
            </Card>

            {dialog?.mode === 'complete' && (
                <CompleteDialog activity={dialog.activity} maxFiles={max_files} onClose={() => setDialog(null)} />
            )}
            {dialog?.mode === 'cancel' && <CancelDialog activity={dialog.activity} onClose={() => setDialog(null)} />}
        </AppLayout>
    );
}

function CompleteDialog({
    activity,
    maxFiles,
    onClose,
}: {
    activity: SecurityActivity;
    maxFiles: number;
    onClose: () => void;
}) {
    const form = useForm<{ result: string; evidence: File[] }>({ result: '', evidence: [] });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/security/activities/${activity.id}/complete`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onClose={onClose} title={`Selesaikan: ${activity.title}`} className="max-w-lg">
            <form onSubmit={submit} className="space-y-4">
                <FormField label="Hasil & tindak lanjut" htmlFor="result" error={errors.result} required>
                    <Textarea
                        id="result"
                        rows={4}
                        value={form.data.result}
                        onChange={(event) => form.setData('result', event.target.value)}
                    />
                </FormField>
                <FormField label="Bukti" htmlFor="evidence" error={evidenceError(errors)} required>
                    <EvidencePicker
                        files={form.data.evidence}
                        max={maxFiles}
                        onChange={(files) => form.setData('evidence', files)}
                    />
                </FormField>
                <ActionErrors errors={errors} keys={['activity']} />
                <div className="flex justify-end gap-2">
                    <Button variant="outline" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        Tandai Selesai
                    </Button>
                </div>
            </form>
        </Dialog>
    );
}

function CancelDialog({ activity, onClose }: { activity: SecurityActivity; onClose: () => void }) {
    const form = useForm<{ note: string }>({ note: '' });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/security/activities/${activity.id}/cancel`, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={`Tandai N/A: ${activity.title}`}
            description="Aktivitas tidak dihitung di KPI. Gunakan hanya bila memang tidak ada aktivitas yang wajib dinilai."
        >
            <form onSubmit={submit} className="space-y-3">
                <Textarea
                    rows={3}
                    value={form.data.note}
                    placeholder="Alasan N/A"
                    onChange={(event) => form.setData('note', event.target.value)}
                />
                <ActionErrors errors={errors} keys={['note', 'activity']} />
                <div className="flex justify-end gap-2">
                    <Button variant="outline" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" variant="destructive" disabled={form.processing}>
                        Tandai N/A
                    </Button>
                </div>
            </form>
        </Dialog>
    );
}
