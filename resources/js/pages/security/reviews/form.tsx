import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FormField } from '@/components/form-field';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input, Textarea } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { ReviewFormData, ReviewFormPageProps } from '@/types/security';

export default function ReviewForm({ options, defaults }: ReviewFormPageProps) {
    const form = useForm<ReviewFormData>({
        project_id: defaults.project_id ?? '',
        title: '',
        scope: '',
        go_live_date: '',
        is_risky: true,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/security/reviews');
    };

    return (
        <AppLayout title="Ajukan Security Clearance" backUrl="/security/reviews">
            <Card className="mx-auto max-w-3xl">
                <CardHeader>
                    <div>
                        <CardTitle>Ajukan Security Clearance</CardTitle>
                        <CardDescription>
                            Sertakan scope release dan akses staging. Release yang menyentuh pembayaran, autentikasi,
                            atau data pelanggan termasuk berisiko.
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-5">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <FormField label="Project" htmlFor="project_id" error={form.errors.project_id} required>
                                <Select
                                    id="project_id"
                                    options={options.projects}
                                    value={form.data.project_id}
                                    onValueChange={(value) => form.setData('project_id', value ?? '')}
                                    placeholder="Pilih project"
                                    aria-invalid={!!form.errors.project_id}
                                />
                            </FormField>
                            <FormField
                                label="Tanggal go-live"
                                htmlFor="go_live_date"
                                error={form.errors.go_live_date}
                                required
                            >
                                <Input
                                    id="go_live_date"
                                    type="date"
                                    value={form.data.go_live_date}
                                    onChange={(event) => form.setData('go_live_date', event.target.value)}
                                />
                            </FormField>
                        </div>

                        <FormField label="Nama release" htmlFor="title" error={form.errors.title} required>
                            <Input
                                id="title"
                                value={form.data.title}
                                placeholder="mis. Checkout v2.3"
                                onChange={(event) => form.setData('title', event.target.value)}
                            />
                        </FormField>

                        <FormField label="Scope & akses staging" htmlFor="scope" error={form.errors.scope}>
                            <Textarea
                                id="scope"
                                rows={5}
                                value={form.data.scope}
                                onChange={(event) => form.setData('scope', event.target.value)}
                            />
                        </FormField>

                        <Checkbox
                            checked={form.data.is_risky}
                            onCheckedChange={(checked) => form.setData('is_risky', checked)}
                            label="Release berisiko (wajib security assessment sebelum go-live)"
                            description="Masuk perhitungan KPI Application Security."
                        />

                        <div className="flex justify-end gap-2 border-t pt-5">
                            <Link href="/security/reviews" className={buttonVariants({ variant: 'outline' })}>
                                Batal
                            </Link>
                            <Button type="submit" disabled={form.processing}>
                                Ajukan
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
