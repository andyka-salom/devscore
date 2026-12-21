import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { DetailList } from '@/components/detail-list';
import { FormField } from '@/components/form-field';
import { TextSection } from '@/components/requests/request-parts';
import { ReviewDialog } from '@/components/review-dialog';
import {
    ActionErrors,
    EvidenceList,
    EvidencePicker,
    FINDING_STATUS_TONE,
    SEVERITY_TONE,
    SlaBadge,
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
import type { FindingShowPageProps, RetestResult } from '@/types/security';

export default function FindingShow({ finding, options, max_files }: FindingShowPageProps) {
    const page = usePage();
    const backUrl = backUrlFrom(page.url, '/security/findings');
    const pageErrors = page.props.errors as Record<string, string | undefined>;
    const [review, setReview] = useState<'approve' | 'reject' | null>(null);
    const [retestOpen, setRetestOpen] = useState(false);
    const retests = finding.retests ?? [];

    return (
        <AppLayout title="Detail Temuan Kerentanan" subtitle={finding.project.name} backUrl={backUrl}>
            <div className="grid gap-6 pb-8 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader className="block pb-4">
                            <div className="mb-3 flex flex-wrap items-center gap-2">
                                <Badge tone={SEVERITY_TONE[finding.severity.value]}>{finding.severity.label}</Badge>
                                <Badge tone={FINDING_STATUS_TONE[finding.status.value]}>{finding.status.label}</Badge>
                                {finding.ready_for_retest && <Badge tone="progress">Siap retest</Badge>}
                                {finding.overdue && <Badge tone="danger">Lewat batas perbaikan</Badge>}
                            </div>
                            <h1 className="text-2xl leading-tight font-bold tracking-tight">{finding.title}</h1>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {finding.project.code} · {finding.project.name}
                                {finding.system ? ` · ${finding.system}` : ''} · oleh {finding.reporter}
                            </p>
                            <div className="mt-4 flex flex-wrap gap-2">
                                {finding.can.review && (
                                    <>
                                        <Button size="sm" onClick={() => setReview('approve')}>
                                            Setujui jadi Bug
                                        </Button>
                                        <Button size="sm" variant="outline" onClick={() => setReview('reject')}>
                                            Tolak
                                        </Button>
                                    </>
                                )}
                                {finding.can.retest && (
                                    <Button size="sm" onClick={() => setRetestOpen(true)}>
                                        Catat Retest
                                    </Button>
                                )}
                            </div>
                            <div className="mt-2">
                                <ActionErrors errors={pageErrors} keys={['finding']} />
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            <TextSection title="Deskripsi" body={finding.description} />
                            <TextSection title="Dampak bisnis" body={finding.business_impact} empty="Tidak diisi." />
                            <TextSection
                                title="Langkah reproduksi"
                                body={finding.steps_to_reproduce}
                                empty="Langkah reproduksi tidak diisi."
                            />
                            <div className="rounded-xl border border-emerald-100 bg-emerald-50/50 p-5">
                                <TextSection title="Rekomendasi perbaikan" body={finding.recommendation} />
                            </div>
                            <section className="space-y-3">
                                <h3 className="text-sm font-semibold tracking-wide uppercase">
                                    Evidence ({finding.evidence.length})
                                </h3>
                                <EvidenceList files={finding.evidence} />
                            </section>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Riwayat retest ({retests.length})</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {retests.length === 0 && (
                                <p className="text-sm text-slate-400 italic">
                                    Belum ada retest. Retest dilakukan setelah item bug perbaikan disetujui Manager.
                                </p>
                            )}
                            {retests.map((retest) => (
                                <div key={retest.id} className="space-y-2 rounded-lg border p-4">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge tone={retest.result.value === 'passed' ? 'success' : 'danger'}>
                                            {retest.result.label}
                                        </Badge>
                                        {retest.on_time !== null && (
                                            <Badge tone={retest.on_time ? 'success' : 'danger'}>
                                                {retest.on_time ? 'Sesuai SLA' : 'Lewat SLA'}
                                            </Badge>
                                        )}
                                        <span className="text-muted-foreground text-xs">
                                            {retest.retester} · {formatDateTime(retest.created_at)}
                                        </span>
                                    </div>
                                    <p className="text-sm whitespace-pre-line">{retest.notes}</p>
                                    <EvidenceList files={retest.evidence} empty="Tanpa evidence." />
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Info className="text-muted-foreground size-4" /> Informasi Temuan
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <DetailList
                                className="sm:grid-cols-1"
                                entries={[
                                    { label: 'Ditemukan', value: formatDateTime(finding.found_at) },
                                    { label: 'Dicatat & dieskalasi', value: formatDateTime(finding.reported_at) },
                                    { label: 'SLA respons', value: <SlaBadge sla={finding.response} /> },
                                    { label: 'Batas perbaikan', value: formatDate(finding.fix_due_at) },
                                    {
                                        label: 'Item bug perbaikan',
                                        value: finding.item ? (
                                            <Link href={finding.item.url} className="text-primary hover:underline">
                                                {finding.item.code} · {finding.item.status.label}
                                            </Link>
                                        ) : (
                                            '—'
                                        ),
                                    },
                                    {
                                        label: 'Review Manager',
                                        value: finding.reviewer
                                            ? `${finding.reviewer} · ${formatDateTime(finding.reviewed_at)}${finding.review_note ? ` — ${finding.review_note}` : ''}`
                                            : '—',
                                    },
                                    { label: 'Ditutup', value: formatDateTime(finding.closed_at) },
                                ]}
                            />
                        </CardContent>
                    </Card>

                    <BlockerCard findingId={finding.id} blocker={finding.blocker} canUpdate={finding.can.update_blocker} />
                </div>
            </div>

            {review && (
                <ReviewDialog
                    baseUrl={`/security/findings/${finding.id}`}
                    mode={review}
                    subject="temuan kerentanan"
                    description={
                        review === 'approve'
                            ? `"${finding.title}" akan dibuat sebagai item bug di backlog ${finding.project.name}, dengan deadline batas perbaikan SLA.`
                            : `"${finding.title}" tidak ditindaklanjuti (mis. false positive atau risiko diterima). Jelaskan alasannya.`
                    }
                    onClose={() => setReview(null)}
                />
            )}

            {retestOpen && (
                <RetestDialog
                    findingId={finding.id}
                    results={options.retest_results}
                    maxFiles={max_files}
                    onClose={() => setRetestOpen(false)}
                />
            )}
        </AppLayout>
    );
}

function RetestDialog({
    findingId,
    results,
    maxFiles,
    onClose,
}: {
    findingId: number;
    results: FindingShowPageProps['options']['retest_results'];
    maxFiles: number;
    onClose: () => void;
}) {
    const form = useForm<{ result: RetestResult; notes: string; evidence: File[] }>({
        result: 'passed',
        notes: '',
        evidence: [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/security/findings/${findingId}/retest`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title="Catat hasil retest"
            description="Lulus menutup temuan. Gagal membuat item bug lanjutan untuk programmer."
            className="max-w-lg"
        >
            <form onSubmit={submit} className="space-y-4">
                <FormField label="Hasil" htmlFor="result" error={errors.result} required>
                    <Select
                        id="result"
                        options={results}
                        value={form.data.result}
                        onValueChange={(value) => value && form.setData('result', value)}
                    />
                </FormField>
                <FormField label="Catatan retest" htmlFor="notes" error={errors.notes} required>
                    <Textarea
                        id="notes"
                        rows={4}
                        value={form.data.notes}
                        onChange={(event) => form.setData('notes', event.target.value)}
                    />
                </FormField>
                <FormField label="Evidence" htmlFor="evidence" error={evidenceError(errors)}>
                    <EvidencePicker
                        files={form.data.evidence}
                        max={maxFiles}
                        onChange={(files) => form.setData('evidence', files)}
                    />
                </FormField>
                <ActionErrors errors={errors} keys={['finding']} />
                <div className="flex justify-end gap-2">
                    <Button variant="outline" onClick={onClose}>
                        Batal
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        Simpan Retest
                    </Button>
                </div>
            </form>
        </Dialog>
    );
}

function BlockerCard({ findingId, blocker, canUpdate }: { findingId: number; blocker: string | null; canUpdate: boolean }) {
    const [value, setValue] = useState(blocker ?? '');
    const [processing, setProcessing] = useState(false);

    if (!canUpdate && !blocker) return null;

    const save = () =>
        router.put(
            `/security/findings/${findingId}/blocker`,
            { blocker: value },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Blocker</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {canUpdate ? (
                    <>
                        <Textarea
                            rows={3}
                            value={value}
                            placeholder="Dependency atau hambatan perbaikan (kosongkan bila tidak ada)"
                            onChange={(event) => setValue(event.target.value)}
                        />
                        <div className="flex justify-end">
                            <Button size="sm" variant="outline" disabled={processing} onClick={save}>
                                Simpan Blocker
                            </Button>
                        </div>
                    </>
                ) : (
                    <p className="text-sm whitespace-pre-line">{blocker}</p>
                )}
            </CardContent>
        </Card>
    );
}
