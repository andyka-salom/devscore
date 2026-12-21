import { useForm, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { DetailList } from '@/components/detail-list';
import { FormField } from '@/components/form-field';
import { TextSection } from '@/components/requests/request-parts';
import {
    ActionErrors,
    EvidenceList,
    EvidencePicker,
    REVIEW_STATUS_TONE,
    evidenceError,
} from '@/components/security/security-parts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { backUrlFrom } from '@/lib/back-url';
import { formatDate, formatDateTime } from '@/lib/format';
import type { ReviewShowPageProps, SecurityReviewStatus } from '@/types/security';

export default function ReviewShow({ review, options, max_files }: ReviewShowPageProps) {
    const page = usePage();
    const backUrl = backUrlFrom(page.url, '/security/reviews');
    const [cancelOpen, setCancelOpen] = useState(false);

    return (
        <AppLayout title="Detail Security Clearance" subtitle={review.project.name} backUrl={backUrl}>
            <div className="grid gap-6 pb-8 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader className="block pb-4">
                            <div className="mb-3 flex flex-wrap items-center gap-2">
                                <Badge tone={REVIEW_STATUS_TONE[review.status.value]}>{review.status.label}</Badge>
                                {review.is_risky && <Badge tone="warning">Release berisiko</Badge>}
                                {review.overdue && <Badge tone="danger">Lewat tanggal go-live</Badge>}
                            </div>
                            <h1 className="text-2xl leading-tight font-bold tracking-tight">{review.title}</h1>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {review.project.code} · go-live {formatDate(review.go_live_date)} · diajukan{' '}
                                {review.requester}
                            </p>
                            {review.can.cancel && (
                                <div className="mt-4">
                                    <Button size="sm" variant="outline" onClick={() => setCancelOpen(true)}>
                                        Batalkan Permintaan
                                    </Button>
                                </div>
                            )}
                        </CardHeader>
                        <CardContent className="space-y-6">
                            <TextSection title="Scope & akses staging" body={review.scope} />
                            {review.decision_note && (
                                <div className="rounded-xl border p-5">
                                    <TextSection title="Catatan rekomendasi" body={review.decision_note} />
                                </div>
                            )}
                            {review.cancel_reason && <TextSection title="Alasan pembatalan" body={review.cancel_reason} />}
                            <section className="space-y-3">
                                <h3 className="text-sm font-semibold tracking-wide uppercase">Security test report</h3>
                                <EvidenceList files={review.evidence} empty="Belum ada laporan." />
                            </section>
                        </CardContent>
                    </Card>

                    {review.can.decide && (
                        <DecisionForm reviewId={review.id} decisions={options.decisions} maxFiles={max_files} />
                    )}
                </div>

                <Card className="h-fit">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Info className="text-muted-foreground size-4" /> Informasi
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <DetailList
                            className="sm:grid-cols-1"
                            entries={[
                                { label: 'Diajukan', value: formatDateTime(review.created_at) },
                                { label: 'Go-live', value: formatDate(review.go_live_date) },
                                { label: 'Reviewer', value: review.reviewer ?? '—' },
                                { label: 'Diputuskan', value: formatDateTime(review.decided_at) },
                                {
                                    label: 'Dinilai sebelum go-live',
                                    value: review.on_time === null ? '—' : review.on_time ? 'Ya' : 'Tidak',
                                },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>

            {cancelOpen && <CancelDialog reviewId={review.id} onClose={() => setCancelOpen(false)} />}
        </AppLayout>
    );
}

function DecisionForm({
    reviewId,
    decisions,
    maxFiles,
}: {
    reviewId: number;
    decisions: ReviewShowPageProps['options']['decisions'];
    maxFiles: number;
}) {
    const form = useForm<{ decision: SecurityReviewStatus; note: string; evidence: File[] }>({
        decision: 'cleared',
        note: '',
        evidence: [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/security/reviews/${reviewId}/decide`, { forceFormData: true, preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Rekomendasi Cyber Security</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="space-y-4">
                    <FormField label="Rekomendasi" htmlFor="decision" error={errors.decision} required>
                        <Select
                            id="decision"
                            options={decisions}
                            value={form.data.decision}
                            onValueChange={(value) => value && form.setData('decision', value)}
                        />
                    </FormField>
                    <FormField
                        label="Catatan"
                        htmlFor="note"
                        error={errors.note}
                        hint="Wajib untuk clear bersyarat atau blocker: sebutkan temuan, mitigasi, dan batas waktunya."
                    >
                        <Textarea
                            id="note"
                            rows={4}
                            value={form.data.note}
                            onChange={(event) => form.setData('note', event.target.value)}
                        />
                    </FormField>
                    <FormField label="Security test report" htmlFor="evidence" error={evidenceError(errors)}>
                        <EvidencePicker
                            files={form.data.evidence}
                            max={maxFiles}
                            onChange={(files) => form.setData('evidence', files)}
                        />
                    </FormField>
                    <ActionErrors errors={errors} keys={['review']} />
                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            Simpan Rekomendasi
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

function CancelDialog({ reviewId, onClose }: { reviewId: number; onClose: () => void }) {
    const form = useForm<{ note: string }>({ note: '' });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/security/reviews/${reviewId}/cancel`, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onClose={onClose} title="Batalkan permintaan clearance" description="Mis. release batal atau ditunda.">
            <form onSubmit={submit} className="space-y-3">
                <Textarea
                    rows={3}
                    value={form.data.note}
                    placeholder="Alasan pembatalan"
                    onChange={(event) => form.setData('note', event.target.value)}
                />
                <ActionErrors errors={errors} keys={['note', 'review']} />
                <div className="flex justify-end gap-2">
                    <Button variant="outline" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" variant="destructive" disabled={form.processing}>
                        Batalkan Permintaan
                    </Button>
                </div>
            </form>
        </Dialog>
    );
}
