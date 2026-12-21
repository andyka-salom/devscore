import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FormField } from '@/components/form-field';
import { EvidencePicker, evidenceError, nowLocal } from '@/components/security/security-parts';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input, Textarea } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { IncidentFormData, IncidentFormPageProps } from '@/types/security';

export default function IncidentForm({ options, max_files }: IncidentFormPageProps) {
    const form = useForm<IncidentFormData>({
        project_id: '',
        title: '',
        severity: 'high',
        source: '',
        affected_systems: '',
        description: '',
        impact: '',
        detected_at: nowLocal(),
        evidence: [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/security/incidents', { forceFormData: true });
    };

    return (
        <AppLayout title="Catat Insiden" backUrl="/security/incidents">
            <Card className="mx-auto max-w-3xl">
                <CardHeader>
                    <div>
                        <CardTitle>Catat Insiden Keamanan</CardTitle>
                        <CardDescription>
                            Catat waktu dan sumber deteksi. Eskalasi ke IT Management harus dicatat dalam SLA respons
                            sesuai severity.
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-5">
                        <FormField label="Judul insiden" htmlFor="title" error={errors.title} required>
                            <Input
                                id="title"
                                value={form.data.title}
                                onChange={(event) => form.setData('title', event.target.value)}
                                aria-invalid={!!errors.title}
                            />
                        </FormField>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <FormField label="Severity" htmlFor="severity" error={errors.severity} required>
                                <Select
                                    id="severity"
                                    options={options.severities}
                                    value={form.data.severity}
                                    onValueChange={(value) => value && form.setData('severity', value)}
                                />
                            </FormField>
                            <FormField label="Waktu terdeteksi" htmlFor="detected_at" error={errors.detected_at} required>
                                <Input
                                    id="detected_at"
                                    type="datetime-local"
                                    value={form.data.detected_at}
                                    onChange={(event) => form.setData('detected_at', event.target.value)}
                                />
                            </FormField>
                            <FormField label="Sumber" htmlFor="source" error={errors.source}>
                                <Input
                                    id="source"
                                    value={form.data.source}
                                    placeholder="mis. Alert Google Workspace, laporan toko"
                                    onChange={(event) => form.setData('source', event.target.value)}
                                />
                            </FormField>
                            <FormField label="Project terkait" htmlFor="project_id" error={errors.project_id}>
                                <Select
                                    id="project_id"
                                    options={options.projects}
                                    value={form.data.project_id}
                                    onValueChange={(value) => form.setData('project_id', value ?? '')}
                                    placeholder="Tidak terkait project"
                                />
                            </FormField>
                        </div>

                        <FormField label="Sistem terdampak" htmlFor="affected_systems" error={errors.affected_systems}>
                            <Input
                                id="affected_systems"
                                value={form.data.affected_systems}
                                placeholder="mis. POS toko A, database member"
                                onChange={(event) => form.setData('affected_systems', event.target.value)}
                            />
                        </FormField>

                        <FormField label="Deskripsi" htmlFor="description" error={errors.description} required>
                            <Textarea
                                id="description"
                                rows={4}
                                value={form.data.description}
                                onChange={(event) => form.setData('description', event.target.value)}
                                aria-invalid={!!errors.description}
                            />
                        </FormField>

                        <FormField label="Dampak" htmlFor="impact" error={errors.impact}>
                            <Textarea
                                id="impact"
                                rows={3}
                                value={form.data.impact}
                                onChange={(event) => form.setData('impact', event.target.value)}
                            />
                        </FormField>

                        <FormField
                            label="Evidence"
                            htmlFor="evidence"
                            error={evidenceError(errors)}
                            hint={`Maks. ${max_files} file (log, screenshot, PDF). Disimpan privat.`}
                        >
                            <EvidencePicker
                                files={form.data.evidence}
                                max={max_files}
                                onChange={(files) => form.setData('evidence', files)}
                            />
                        </FormField>

                        <div className="flex justify-end gap-2 border-t pt-5">
                            <Link href="/security/incidents" className={buttonVariants({ variant: 'outline' })}>
                                Batal
                            </Link>
                            <Button type="submit" disabled={form.processing}>
                                Catat Insiden
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
