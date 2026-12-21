import { useForm, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';
import type { FormEvent } from 'react';

import { DetailList } from '@/components/detail-list';
import { FormField } from '@/components/form-field';
import { TextSection } from '@/components/requests/request-parts';
import {
    ActionErrors,
    EvidenceList,
    EvidencePicker,
    INCIDENT_STATUS_TONE,
    SEVERITY_TONE,
    SlaBadge,
    evidenceError,
} from '@/components/security/security-parts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { backUrlFrom } from '@/lib/back-url';
import { formatDateTime } from '@/lib/format';
import type { IncidentShowPageProps, SecurityIncident } from '@/types/security';

export default function IncidentShow({ incident, max_files }: IncidentShowPageProps) {
    const backUrl = backUrlFrom(usePage().url, '/security/incidents');

    return (
        <AppLayout title="Detail Insiden" subtitle={incident.affected_systems ?? 'Insiden keamanan'} backUrl={backUrl}>
            <div className="grid gap-6 pb-8 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Card>
                        <CardHeader className="block pb-4">
                            <div className="mb-3 flex flex-wrap items-center gap-2">
                                <Badge tone={SEVERITY_TONE[incident.severity.value]}>{incident.severity.label}</Badge>
                                <Badge tone={INCIDENT_STATUS_TONE[incident.status.value]}>{incident.status.label}</Badge>
                            </div>
                            <h1 className="text-2xl leading-tight font-bold tracking-tight">{incident.title}</h1>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {incident.source ?? 'Sumber tidak dicatat'} · oleh {incident.reporter}
                            </p>
                        </CardHeader>
                        <CardContent className="space-y-6">
                            <TextSection title="Deskripsi" body={incident.description} />
                            <TextSection title="Dampak" body={incident.impact} empty="Tidak diisi." />
                            {incident.status.value === 'closed' && (
                                <div className="space-y-4 rounded-xl border border-emerald-100 bg-emerald-50/50 p-5">
                                    <TextSection title="Akar masalah" body={incident.root_cause} />
                                    <TextSection title="Rencana pencegahan" body={incident.prevention} />
                                </div>
                            )}
                            <section className="space-y-3">
                                <h3 className="text-sm font-semibold tracking-wide uppercase">Evidence awal</h3>
                                <EvidenceList files={incident.evidence} />
                            </section>
                        </CardContent>
                    </Card>

                    {incident.can.advance && incident.next && (
                        <AdvanceForm incident={incident} next={incident.next} maxFiles={max_files} />
                    )}

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Riwayat penanganan</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ol className="space-y-4 border-l pl-5">
                                {(incident.updates ?? []).map((update) => (
                                    <li key={update.id} className="relative space-y-1.5">
                                        <span className="bg-primary absolute top-1.5 -left-[25px] size-2.5 rounded-full" />
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge tone={INCIDENT_STATUS_TONE[update.status.value]}>
                                                {update.status.label}
                                            </Badge>
                                            <span className="text-muted-foreground text-xs">
                                                {update.user} · {formatDateTime(update.created_at)}
                                            </span>
                                        </div>
                                        <p className="text-sm whitespace-pre-line">{update.note}</p>
                                        {update.evidence.length > 0 && <EvidenceList files={update.evidence} />}
                                    </li>
                                ))}
                            </ol>
                        </CardContent>
                    </Card>
                </div>

                <Card className="h-fit">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Info className="text-muted-foreground size-4" /> Linimasa
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <DetailList
                            className="sm:grid-cols-1"
                            entries={[
                                { label: 'Project', value: incident.project?.name ?? '—' },
                                { label: 'Terdeteksi', value: formatDateTime(incident.detected_at) },
                                { label: 'Dieskalasi', value: formatDateTime(incident.escalated_at) },
                                { label: 'SLA eskalasi', value: <SlaBadge sla={incident.response} label="Eskalasi" /> },
                                { label: 'Dikendalikan', value: formatDateTime(incident.contained_at) },
                                { label: 'Dipulihkan', value: formatDateTime(incident.recovered_at) },
                                { label: 'Ditutup', value: formatDateTime(incident.closed_at) },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

function AdvanceForm({
    incident,
    next,
    maxFiles,
}: {
    incident: SecurityIncident;
    next: NonNullable<SecurityIncident['next']>;
    maxFiles: number;
}) {
    const form = useForm<{ note: string; root_cause: string; prevention: string; evidence: File[] }>({
        note: '',
        root_cause: '',
        prevention: '',
        evidence: [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/security/incidents/${incident.id}/advance`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Tahap berikutnya: {next.label}</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="space-y-4">
                    <FormField label="Catatan tindakan" htmlFor="note" error={errors.note} required>
                        <Textarea
                            id="note"
                            rows={3}
                            value={form.data.note}
                            placeholder={
                                next.value === 'escalated'
                                    ? 'Siapa yang diinformasikan (IT Management, PIC sistem, legal bila data pribadi)'
                                    : 'Tindakan yang dilakukan pada tahap ini'
                            }
                            onChange={(event) => form.setData('note', event.target.value)}
                        />
                    </FormField>
                    {next.requires_postmortem && (
                        <>
                            <FormField label="Akar masalah" htmlFor="root_cause" error={errors.root_cause} required>
                                <Textarea
                                    id="root_cause"
                                    rows={3}
                                    value={form.data.root_cause}
                                    onChange={(event) => form.setData('root_cause', event.target.value)}
                                />
                            </FormField>
                            <FormField label="Rencana pencegahan" htmlFor="prevention" error={errors.prevention} required>
                                <Textarea
                                    id="prevention"
                                    rows={3}
                                    value={form.data.prevention}
                                    onChange={(event) => form.setData('prevention', event.target.value)}
                                />
                            </FormField>
                        </>
                    )}
                    <FormField label="Evidence" htmlFor="evidence" error={evidenceError(errors)}>
                        <EvidencePicker
                            files={form.data.evidence}
                            max={maxFiles}
                            onChange={(files) => form.setData('evidence', files)}
                        />
                    </FormField>
                    <ActionErrors errors={errors} keys={['status']} />
                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            {next.label}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
