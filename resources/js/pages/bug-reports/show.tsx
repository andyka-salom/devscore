import { usePage } from '@inertiajs/react';
import { CalendarDays, Info, User } from 'lucide-react';

import { DetailList } from '@/components/detail-list';
import {
    PRIORITY_TONE,
    REQUEST_STATUS_TONE,
    ReviewActions,
    ReviewHistory,
    TextSection,
} from '@/components/requests/request-parts';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { backUrlFrom } from '@/lib/back-url';
import { formatDateTime } from '@/lib/format';
import type { BugReportShowPageProps } from '@/types/bug-report';

export default function BugReportShow({ report }: BugReportShowPageProps) {
    const backUrl = backUrlFrom(usePage().url, '/bug-reports');

    return (
        <AppLayout title="Detail Temuan Bug" subtitle={report.project.name} backUrl={backUrl}>
            <div className="grid gap-6 pb-8 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card className="overflow-hidden border-slate-200/60 shadow-sm">
                        <div className="h-2 w-full bg-gradient-to-r from-red-500 to-orange-400" />
                        <CardHeader className="pb-4">
                            <div className="mb-3 flex flex-wrap items-center gap-2">
                                <Badge tone="danger">Bug</Badge>
                                <Badge tone={PRIORITY_TONE[report.priority.value]}>{report.priority.label}</Badge>
                                <Badge tone={REQUEST_STATUS_TONE[report.status.value]}>{report.status.label}</Badge>
                            </div>
                            <h1 className="text-2xl leading-tight font-bold tracking-tight text-slate-900">
                                {report.title}
                            </h1>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {report.project.code} · {report.project.name} · oleh {report.reporter}
                            </p>
                            <div className="mt-4">
                                <ReviewActions
                                    request={report}
                                    entity="bug"
                                    baseUrl={`/bug-reports/${report.id}`}
                                    subject="temuan bug"
                                />
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-6 pt-2">
                            <div className="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                                <TextSection title="Deskripsi" body={report.description} />
                            </div>
                            <div className="rounded-xl border border-red-100 bg-red-50/50 p-5">
                                <TextSection
                                    title="Langkah Reproduksi"
                                    body={report.steps_to_reproduce}
                                    empty="Langkah reproduksi tidak diisi."
                                />
                            </div>
                            <section className="rounded-xl border border-slate-100 bg-slate-50/50 p-5">
                                <h3 className="mb-3 text-sm font-semibold tracking-wide text-slate-800 uppercase">
                                    Bukti Foto ({report.photos.length})
                                </h3>
                                {report.photos.length > 0 ? (
                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                        {report.photos.map((url, index) => (
                                            <a
                                                key={url}
                                                href={url}
                                                target="_blank"
                                                rel="noreferrer"
                                                title={`Buka bukti foto ${index + 1}`}
                                                className="block overflow-hidden rounded-lg border border-slate-200 bg-white"
                                            >
                                                <img
                                                    src={url}
                                                    alt={`Bukti foto ${index + 1}`}
                                                    className="aspect-video w-full object-cover transition-transform hover:scale-105"
                                                />
                                            </a>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="text-sm text-slate-400 italic">Tidak ada bukti foto.</p>
                                )}
                            </section>
                        </CardContent>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card className="border-slate-200/60 shadow-sm">
                        <CardHeader className="border-b border-slate-100 bg-slate-50/50 pb-4">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Info className="text-muted-foreground size-4" />
                                Informasi Temuan
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-5">
                            <DetailList
                                className="gap-y-4 sm:grid-cols-1"
                                entries={[
                                    { label: 'Project', value: `${report.project.code} · ${report.project.name}` },
                                    { label: 'Prioritas', value: report.priority.label },
                                    { label: 'Status', value: report.status.label },
                                    {
                                        label: 'Dilaporkan oleh',
                                        value: (
                                            <span className="flex items-center gap-1.5">
                                                <User className="text-muted-foreground size-3.5" /> {report.reporter}
                                            </span>
                                        ),
                                    },
                                    {
                                        label: 'Tanggal laporan',
                                        value: (
                                            <span className="flex items-center gap-1.5">
                                                <CalendarDays className="text-muted-foreground size-3.5" />
                                                {formatDateTime(report.created_at)}
                                            </span>
                                        ),
                                    },
                                ]}
                            />
                        </CardContent>
                    </Card>

                    <ReviewHistory request={report} author={report.reporter} />
                </div>
            </div>
        </AppLayout>
    );
}
