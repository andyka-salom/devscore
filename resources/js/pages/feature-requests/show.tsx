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
import type { FeatureRequestShowPageProps } from '@/types/feature-request';

export default function FeatureRequestShow({ request }: FeatureRequestShowPageProps) {
    const backUrl = backUrlFrom(usePage().url, '/feature-requests');

    return (
        <AppLayout title="Detail Permintaan Fitur" subtitle={request.project.name} backUrl={backUrl}>
            <div className="grid gap-6 pb-8 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card className="overflow-hidden border-slate-200/60 shadow-sm">
                        <div className="from-primary h-2 w-full bg-gradient-to-r to-amber-400" />
                        <CardHeader className="pb-4">
                            <div className="mb-3 flex flex-wrap items-center gap-2">
                                <Badge tone="info">{request.kind.label}</Badge>
                                <Badge tone={PRIORITY_TONE[request.priority.value]}>{request.priority.label}</Badge>
                                <Badge tone={REQUEST_STATUS_TONE[request.status.value]}>{request.status.label}</Badge>
                            </div>
                            <h1 className="text-2xl leading-tight font-bold tracking-tight text-slate-900">
                                {request.title}
                            </h1>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {request.project.code} · {request.project.name} · oleh {request.requester}
                            </p>
                            <div className="mt-4">
                                <ReviewActions
                                    request={request}
                                    entity="feature"
                                    baseUrl={`/feature-requests/${request.id}`}
                                    subject="permintaan"
                                />
                            </div>
                        </CardHeader>
                        <CardContent className="pt-2">
                            <div className="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                                <TextSection title="Deskripsi" body={request.description} />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card className="border-slate-200/60 shadow-sm">
                        <CardHeader className="border-b border-slate-100 bg-slate-50/50 pb-4">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Info className="text-muted-foreground size-4" />
                                Informasi Permintaan
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-5">
                            <DetailList
                                className="gap-y-4 sm:grid-cols-1"
                                entries={[
                                    { label: 'Project', value: `${request.project.code} · ${request.project.name}` },
                                    { label: 'Jenis', value: request.kind.label },
                                    { label: 'Prioritas', value: request.priority.label },
                                    { label: 'Status', value: request.status.label },
                                    {
                                        label: 'Diajukan oleh',
                                        value: (
                                            <span className="flex items-center gap-1.5">
                                                <User className="text-muted-foreground size-3.5" /> {request.requester}
                                            </span>
                                        ),
                                    },
                                    {
                                        label: 'Tanggal pengajuan',
                                        value: (
                                            <span className="flex items-center gap-1.5">
                                                <CalendarDays className="text-muted-foreground size-3.5" />
                                                {formatDateTime(request.created_at)}
                                            </span>
                                        ),
                                    },
                                ]}
                            />
                        </CardContent>
                    </Card>

                    <ReviewHistory request={request} author={request.requester} />
                </div>
            </div>
        </AppLayout>
    );
}
