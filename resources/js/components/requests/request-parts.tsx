import { Link } from '@inertiajs/react';
import { CheckCircle2, Forward, Send, XCircle, type LucideIcon } from 'lucide-react';
import { useState, type ReactNode } from 'react';

import { ReviewDialog, type ReviewMode } from '@/components/review-dialog';
import type { BadgeTone } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import { reviewDescription } from '@/lib/review-copy';
import { cn } from '@/lib/utils';
import type { Priority } from '@/types';

/** Status permintaan fitur & temuan bug memakai nilai yang sama. */
export type RequestStatus = 'pending' | 'awaiting_chief' | 'approved' | 'rejected';

export const REQUEST_STATUS_TONE: Record<RequestStatus, BadgeTone> = {
    pending: 'warning',
    awaiting_chief: 'info',
    approved: 'success',
    rejected: 'danger',
};

export const PRIORITY_TONE: Record<Priority, BadgeTone> = {
    low: 'neutral',
    medium: 'info',
    high: 'warning',
    critical: 'danger',
};

/** Field bersama FeatureRequestResource & BugReportResource yang dipakai halaman detail. */
export interface ReviewableRequest {
    id: number;
    title: string;
    status: { value: RequestStatus; label: string };
    project: { code: string; name: string };
    reviewer: string | null;
    review_note: string | null;
    reviewed_at: string | null;
    created_at: string | null;
    item: { code: string; url: string } | null;
    escalated_by: string | null;
    escalated_at: string | null;
    escalation_note: string | null;
    can_review: boolean;
    can_escalate: boolean;
}

/** Bagian teks panjang pada halaman detail; teks kosong ditampilkan sebagai placeholder. */
export function TextSection({
    title,
    body,
    empty = 'Tidak ada penjelasan tambahan.',
}: {
    title: string;
    body: string | null;
    empty?: string;
}) {
    return (
        <section className="space-y-2">
            <h3 className="text-sm font-semibold tracking-wide text-slate-800 uppercase">{title}</h3>
            {body ? (
                <div className="text-[15px] leading-relaxed whitespace-pre-line text-slate-600">{body}</div>
            ) : (
                <p className="text-sm text-slate-400 italic">{empty}</p>
            )}
        </section>
    );
}

/** Tombol Setujui / Teruskan ke Chief / Tolak beserta dialog catatannya. */
export function ReviewActions({
    request,
    entity,
    baseUrl,
    subject,
}: {
    request: ReviewableRequest;
    entity: 'feature' | 'bug';
    baseUrl: string;
    subject: string;
}) {
    const [mode, setMode] = useState<ReviewMode | null>(null);

    if (!request.can_review) return null;

    return (
        <>
            <div className="flex flex-wrap gap-2">
                <Button size="sm" onClick={() => setMode('approve')}>
                    Setujui
                </Button>
                {request.can_escalate && (
                    <Button size="sm" variant="outline" onClick={() => setMode('escalate')}>
                        Teruskan ke Chief
                    </Button>
                )}
                <Button size="sm" variant="outline" onClick={() => setMode('reject')}>
                    Tolak
                </Button>
            </div>
            {mode && (
                <ReviewDialog
                    baseUrl={baseUrl}
                    mode={mode}
                    subject={subject}
                    description={reviewDescription(entity, mode, request.title, request.project.name)}
                    onClose={() => setMode(null)}
                />
            )}
        </>
    );
}

interface HistoryEntry {
    icon: LucideIcon;
    tone: string;
    title: string;
    at: string | null;
    body?: ReactNode;
}

/** Riwayat pengajuan → diteruskan ke Chief → keputusan, beserta task/bug hasil persetujuan. */
export function ReviewHistory({ request, author }: { request: ReviewableRequest; author: string }) {
    const entries: HistoryEntry[] = [
        { icon: Send, tone: 'bg-slate-100 text-slate-600', title: `Diajukan oleh ${author}`, at: request.created_at },
    ];

    if (request.escalated_by) {
        entries.push({
            icon: Forward,
            tone: 'bg-blue-50 text-blue-600',
            title: `Diteruskan ke Chief oleh ${request.escalated_by}`,
            at: request.escalated_at,
            body: request.escalation_note,
        });
    }

    if (request.status.value === 'approved' || request.status.value === 'rejected') {
        const approved = request.status.value === 'approved';
        entries.push({
            icon: approved ? CheckCircle2 : XCircle,
            tone: approved ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600',
            title: `${approved ? 'Disetujui' : 'Ditolak'}${request.reviewer ? ` oleh ${request.reviewer}` : ''}`,
            at: request.reviewed_at,
            body: (
                <>
                    {request.review_note && <p className="whitespace-pre-line">{request.review_note}</p>}
                    {request.item && (
                        <Link
                            href={request.item.url}
                            className="text-primary mt-1 inline-block font-medium hover:underline"
                        >
                            Lihat item {request.item.code}
                        </Link>
                    )}
                </>
            ),
        });
    }

    return (
        <Card className="border-slate-200/60 shadow-sm">
            <CardHeader className="border-b border-slate-100 bg-slate-50/50 pb-4">
                <CardTitle className="text-base">Riwayat Review</CardTitle>
            </CardHeader>
            <CardContent className="p-5">
                <ol className="space-y-5">
                    {entries.map((entry, index) => (
                        <li key={index} className="flex gap-3">
                            <span
                                className={cn(
                                    'flex size-8 shrink-0 items-center justify-center rounded-full',
                                    entry.tone,
                                )}
                            >
                                <entry.icon className="size-4" />
                            </span>
                            <div className="min-w-0 text-sm">
                                <p className="font-medium text-slate-900">{entry.title}</p>
                                <p className="text-muted-foreground text-xs">{formatDateTime(entry.at)}</p>
                                {entry.body && <div className="mt-1.5 text-slate-600">{entry.body}</div>}
                            </div>
                        </li>
                    ))}
                    {(request.status.value === 'pending' || request.status.value === 'awaiting_chief') && (
                        <li className="text-muted-foreground pl-11 text-xs italic">
                            {request.status.value === 'pending'
                                ? 'Menunggu keputusan Manager.'
                                : 'Menunggu keputusan Chief.'}
                        </li>
                    )}
                </ol>
            </CardContent>
        </Card>
    );
}
