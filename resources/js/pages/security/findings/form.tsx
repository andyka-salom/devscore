import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FormField } from '@/components/form-field';
import { EvidencePicker, evidenceError, nowLocal } from '@/components/security/security-parts';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input, Textarea } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { FindingFormData, FindingFormPageProps } from '@/types/security';

export default function FindingForm({ options, defaults, max_files }: FindingFormPageProps) {
    const form = useForm<FindingFormData>({
        project_id: defaults.project_id ?? '',
        title: '',
        system: '',
        severity: 'high',
        description: '',
        business_impact: '',
        steps_to_reproduce: '',
        recommendation: '',
        found_at: nowLocal(),
        evidence: [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/security/findings', { forceFormData: true });
    };

    return (
        <AppLayout title="Catat Temuan Kerentanan" backUrl="/security/findings">
            <Card className="mx-auto max-w-3xl">
                <CardHeader>
                    <div>
                        <CardTitle>Catat Temuan Kerentanan</CardTitle>
                        <CardDescription>
                            Temuan langsung dieskalasi ke Manager. Waktu antara ditemukan dan dicatat dinilai terhadap
                            SLA respons sesuai severity. Jangan cantumkan password, API key, atau data pelanggan mentah.
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-5">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <FormField label="Project" htmlFor="project_id" error={errors.project_id} required>
                                <Select
                                    id="project_id"
                                    options={options.projects}
                                    value={form.data.project_id}
                                    onValueChange={(value) => form.setData('project_id', value ?? '')}
                                    placeholder="Pilih project"
                                    aria-invalid={!!errors.project_id}
                                />
                            </FormField>
                            <FormField label="Sistem / modul" htmlFor="system" error={errors.system}>
                                <Input
                                    id="system"
                                    value={form.data.system}
                                    placeholder="mis. Checkout, API POS, Finance"
                                    onChange={(event) => form.setData('system', event.target.value)}
                                />
                            </FormField>
                            <FormField label="Severity" htmlFor="severity" error={errors.severity} required>
                                <Select
                                    id="severity"
                                    options={options.severities}
                                    value={form.data.severity}
                                    onValueChange={(value) => value && form.setData('severity', value)}
                                />
                            </FormField>
                            <FormField label="Waktu ditemukan" htmlFor="found_at" error={errors.found_at} required>
                                <Input
                                    id="found_at"
                                    type="datetime-local"
                                    value={form.data.found_at}
                                    onChange={(event) => form.setData('found_at', event.target.value)}
                                />
                            </FormField>
                        </div>

                        <FormField label="Judul temuan" htmlFor="title" error={errors.title} required>
                            <Input
                                id="title"
                                value={form.data.title}
                                onChange={(event) => form.setData('title', event.target.value)}
                                aria-invalid={!!errors.title}
                            />
                        </FormField>

                        <FormField label="Deskripsi" htmlFor="description" error={errors.description}>
                            <Textarea
                                id="description"
                                rows={4}
                                value={form.data.description}
                                onChange={(event) => form.setData('description', event.target.value)}
                            />
                        </FormField>

                        <FormField
                            label="Dampak bisnis"
                            htmlFor="business_impact"
                            error={errors.business_impact}
                            hint="Risiko bagi operasional, data, atau transaksi bila celah dieksploitasi."
                        >
                            <Textarea
                                id="business_impact"
                                rows={3}
                                value={form.data.business_impact}
                                onChange={(event) => form.setData('business_impact', event.target.value)}
                            />
                        </FormField>

                        <FormField
                            label="Langkah reproduksi"
                            htmlFor="steps_to_reproduce"
                            error={errors.steps_to_reproduce}
                        >
                            <Textarea
                                id="steps_to_reproduce"
                                rows={4}
                                value={form.data.steps_to_reproduce}
                                onChange={(event) => form.setData('steps_to_reproduce', event.target.value)}
                            />
                        </FormField>

                        <FormField
                            label="Rekomendasi perbaikan"
                            htmlFor="recommendation"
                            error={errors.recommendation}
                            hint="Disalin ke item bug perbaikan untuk programmer."
                            required
                        >
                            <Textarea
                                id="recommendation"
                                rows={4}
                                value={form.data.recommendation}
                                onChange={(event) => form.setData('recommendation', event.target.value)}
                                aria-invalid={!!errors.recommendation}
                            />
                        </FormField>

                        <FormField
                            label="Evidence"
                            htmlFor="evidence"
                            error={evidenceError(errors)}
                            hint={`Maks. ${max_files} file (gambar, PDF, teks/log), masing-masing 10MB. Disimpan privat.`}
                        >
                            <EvidencePicker
                                files={form.data.evidence}
                                max={max_files}
                                onChange={(files) => form.setData('evidence', files)}
                            />
                        </FormField>

                        <div className="flex justify-end gap-2 border-t pt-5">
                            <Link href="/security/findings" className={buttonVariants({ variant: 'outline' })}>
                                Batal
                            </Link>
                            <Button type="submit" disabled={form.processing}>
                                Catat & Eskalasi
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
