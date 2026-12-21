import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { FormField } from '@/components/form-field';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input, Textarea } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { ActivityFormData, ActivityFormPageProps } from '@/types/security';

export default function ActivityForm({ options, defaults }: ActivityFormPageProps) {
    const form = useForm<ActivityFormData>({
        type: defaults.type ?? '',
        title: '',
        description: '',
        project_id: '',
        assignee_id: defaults.assignee_id ?? '',
        due_date: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/security/activities');
    };

    return (
        <AppLayout title="Jadwalkan Aktivitas" backUrl="/security/activities">
            <Card className="mx-auto max-w-3xl">
                <CardHeader>
                    <div>
                        <CardTitle>Jadwalkan Aktivitas Rutin</CardTitle>
                        <CardDescription>
                            Setiap jenis aktivitas menjadi dasar satu indikator KPI Cyber Security. Aktivitas dinilai
                            tepat waktu bila selesai paling lambat pada tanggal jatuh tempo.
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    <form onSubmit={submit} className="space-y-5">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <FormField label="Jenis aktivitas" htmlFor="type" error={form.errors.type} required>
                                <Select
                                    id="type"
                                    options={options.types}
                                    value={form.data.type}
                                    onValueChange={(value) => form.setData('type', value ?? '')}
                                    placeholder="Pilih jenis"
                                />
                            </FormField>
                            <FormField label="Jatuh tempo" htmlFor="due_date" error={form.errors.due_date} required>
                                <Input
                                    id="due_date"
                                    type="date"
                                    value={form.data.due_date}
                                    onChange={(event) => form.setData('due_date', event.target.value)}
                                />
                            </FormField>
                            <FormField
                                label="Penanggung jawab"
                                htmlFor="assignee_id"
                                error={form.errors.assignee_id}
                                required
                            >
                                <Select
                                    id="assignee_id"
                                    options={options.assignees}
                                    value={form.data.assignee_id}
                                    onValueChange={(value) => form.setData('assignee_id', value ?? '')}
                                    placeholder="Pilih Cyber Security"
                                />
                            </FormField>
                            <FormField label="Project / aset" htmlFor="project_id" error={form.errors.project_id}>
                                <Select
                                    id="project_id"
                                    options={options.projects}
                                    value={form.data.project_id}
                                    onValueChange={(value) => form.setData('project_id', value ?? '')}
                                    placeholder="Tidak terkait project"
                                />
                            </FormField>
                        </div>

                        <FormField label="Judul" htmlFor="title" error={form.errors.title} required>
                            <Input
                                id="title"
                                value={form.data.title}
                                placeholder="mis. Audit akun administrator & MFA"
                                onChange={(event) => form.setData('title', event.target.value)}
                            />
                        </FormField>

                        <FormField label="Deskripsi / checklist" htmlFor="description" error={form.errors.description}>
                            <Textarea
                                id="description"
                                rows={4}
                                value={form.data.description}
                                onChange={(event) => form.setData('description', event.target.value)}
                            />
                        </FormField>

                        <div className="flex justify-end gap-2 border-t pt-5">
                            <Link href="/security/activities" className={buttonVariants({ variant: 'outline' })}>
                                Batal
                            </Link>
                            <Button type="submit" disabled={form.processing}>
                                Jadwalkan
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
