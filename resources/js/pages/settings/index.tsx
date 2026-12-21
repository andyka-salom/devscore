import { useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input, InputError } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import type { CyberIndicatorKey } from '@/types/kpi';
import type { SecuritySeverity } from '@/types/security';
import type { KpiSettings, SettingsPageProps } from '@/types/settings';

const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const DIFFICULTY_KEYS = ['1', '2', '3', '4', '5'] as const;
const QUALITY_KEYS = [
    { key: 'none', label: 'Tanpa bug' },
    { key: 'minor', label: 'Bug minor' },
    { key: 'major', label: 'Bug major' },
    { key: 'critical', label: 'Bug critical' },
] as const;

const CYBER_INDICATORS: { key: CyberIndicatorKey; label: string; unit: string }[] = [
    { key: 'application_security', label: 'Application Security', unit: '%' },
    { key: 'vulnerability_management', label: 'Vulnerability Management', unit: '%' },
    { key: 'access_management', label: 'Access Management', unit: '%' },
    { key: 'security_monitoring', label: 'Security Monitoring', unit: '%' },
    { key: 'incident_response', label: 'Incident Response', unit: '%' },
    { key: 'backup_recovery', label: 'Backup & Recovery', unit: '%' },
    { key: 'data_protection', label: 'Data Protection', unit: '%' },
    { key: 'infrastructure_security', label: 'Infrastructure Security', unit: '%' },
    { key: 'security_awareness', label: 'Security Awareness', unit: 'edukasi/bulan' },
    { key: 'security_reporting', label: 'Security Reporting', unit: '%' },
];
const SEVERITIES: { key: SecuritySeverity; label: string }[] = [
    { key: 'critical', label: 'Critical' },
    { key: 'high', label: 'High' },
    { key: 'medium', label: 'Medium' },
    { key: 'low', label: 'Low' },
];

/** Bobot & toleransi disimpan sebagai pecahan (0.4) tetapi diedit sebagai persen (40). */
const toPercent = (value: number) => Math.round(value * 1000) / 10;
const fromPercent = (value: string) => (value === '' ? 0 : Number(value) / 100);

export default function Settings({ settings, holidays, can }: SettingsPageProps) {
    const form = useForm<KpiSettings>(settings);
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put('/settings', { preserveScroll: true });
    };

    const programmerTotal = Object.values(form.data.programmer_weights).reduce((a, b) => a + b, 0);
    const qaTotal = Object.values(form.data.qa_weights).reduce((a, b) => a + b, 0);
    const cyberTotal = Object.values(form.data.cyber_indicators).reduce((sum, entry) => sum + entry.weight, 0);
    const setIndicator = (key: CyberIndicatorKey, field: 'weight' | 'target', value: string) =>
        form.setData('cyber_indicators', {
            ...form.data.cyber_indicators,
            [key]: { ...form.data.cyber_indicators[key], [field]: value === '' ? 0 : Number(value) },
        });

    return (
        <AppLayout title="Pengaturan" subtitle="KPI, workflow, dan kalender kerja">
            <form onSubmit={submit}>
                <fieldset disabled={!can.manage} className="space-y-6">
                <Section title="Poin per difficulty" description="Dipakai untuk produktivitas KPI dan progres project.">
                    <div className="grid grid-cols-5 gap-3">
                        {DIFFICULTY_KEYS.map((key) => (
                            <FormField key={key} label={`Level ${key}`} error={errors[`difficulty_points.${key}`]}>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.difficulty_points[key]}
                                    onChange={(event) =>
                                        form.setData('difficulty_points', {
                                            ...form.data.difficulty_points,
                                            [key]: Number(event.target.value),
                                        })
                                    }
                                />
                            </FormField>
                        ))}
                    </div>
                </Section>

                <Section title="KPI Programmer">
                    <FormField
                        label="Target poin per hari kerja"
                        error={errors.daily_target_points}
                        className="sm:w-1/2"
                    >
                        <Input
                            type="number"
                            min={0.5}
                            step="0.5"
                            value={form.data.daily_target_points}
                            onChange={(event) => form.setData('daily_target_points', Number(event.target.value))}
                        />
                    </FormField>
                    <p className="text-muted-foreground text-xs">
                        Target bulanan = target per hari × hari kerja efektif (di luar hari libur).
                    </p>
                    <WeightInputs
                        weights={form.data.programmer_weights}
                        labels={{ productivity: 'Produktivitas', timeliness: 'Tepat waktu', quality: 'Kualitas' }}
                        onChange={(weights) => form.setData('programmer_weights', weights)}
                        total={programmerTotal}
                        error={errors.programmer_weights}
                    />
                    <div className="space-y-2">
                        <p className="text-sm font-medium">Skor kualitas per hasil testing pertama</p>
                        <div className="grid gap-3 sm:grid-cols-4">
                            {QUALITY_KEYS.map(({ key, label }) => (
                                <FormField key={key} label={label} error={errors[`quality_scores.${key}`]}>
                                    <Input
                                        type="number"
                                        min={0}
                                        max={100}
                                        value={form.data.quality_scores[key]}
                                        onChange={(event) =>
                                            form.setData('quality_scores', {
                                                ...form.data.quality_scores,
                                                [key]: Number(event.target.value),
                                            })
                                        }
                                    />
                                </FormField>
                            ))}
                        </div>
                    </div>
                </Section>

                <Section title="KPI QA">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField label="Target keputusan QA per bulan" error={errors.qa_monthly_throughput_target}>
                            <Input
                                type="number"
                                min={1}
                                value={form.data.qa_monthly_throughput_target}
                                onChange={(event) =>
                                    form.setData('qa_monthly_throughput_target', Number(event.target.value))
                                }
                            />
                        </FormField>
                        <FormField label="Target waktu review (jam kerja)" error={errors.qa_review_target_hours}>
                            <Input
                                type="number"
                                min={0.5}
                                step="0.5"
                                value={form.data.qa_review_target_hours}
                                onChange={(event) => form.setData('qa_review_target_hours', Number(event.target.value))}
                            />
                        </FormField>
                    </div>
                    <WeightInputs
                        weights={form.data.qa_weights}
                        labels={{ throughput: 'Throughput', speed: 'Kecepatan', accuracy: 'Akurasi' }}
                        onChange={(weights) => form.setData('qa_weights', weights)}
                        total={qaTotal}
                        error={errors.qa_weights}
                    />
                </Section>

                <Section
                    title="KPI Cyber Security"
                    description="Pedoman HS-IT-CS-001 BAB 03. Poin indikator = min(bobot, realisasi ÷ target × bobot)."
                >
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="text-muted-foreground text-left text-xs">
                                    <th className="pb-2 font-medium">Indikator</th>
                                    <th className="w-32 pb-2 font-medium">Bobot (poin)</th>
                                    <th className="w-44 pb-2 font-medium">Target</th>
                                </tr>
                            </thead>
                            <tbody>
                                {CYBER_INDICATORS.map(({ key, label, unit }) => (
                                    <tr key={key} className="border-t">
                                        <td className="py-2 pr-3">{label}</td>
                                        <td className="py-2 pr-3">
                                            <Input
                                                type="number"
                                                min={0}
                                                max={100}
                                                value={form.data.cyber_indicators[key].weight}
                                                onChange={(event) => setIndicator(key, 'weight', event.target.value)}
                                                aria-invalid={!!errors[`cyber_indicators.${key}.weight`]}
                                            />
                                        </td>
                                        <td className="py-2">
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    type="number"
                                                    min={0}
                                                    step="0.5"
                                                    value={form.data.cyber_indicators[key].target}
                                                    onChange={(event) => setIndicator(key, 'target', event.target.value)}
                                                    aria-invalid={!!errors[`cyber_indicators.${key}.target`]}
                                                />
                                                <span className="text-muted-foreground shrink-0 text-xs">{unit}</span>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <p
                        className={
                            Math.abs(cyberTotal - 100) < 0.001
                                ? 'text-muted-foreground text-xs'
                                : 'text-destructive text-xs'
                        }
                    >
                        Total bobot: {cyberTotal} poin {Math.abs(cyberTotal - 100) < 0.001 ? '' : '(harus 100)'}
                    </p>
                    <InputError message={errors.cyber_indicators} />

                    <div className="space-y-2">
                        <p className="text-sm font-medium">SLA per severity</p>
                        <div className="grid gap-3 sm:grid-cols-4">
                            {SEVERITIES.map(({ key, label }) => (
                                <div key={key} className="space-y-2 rounded-lg border p-3">
                                    <p className="text-sm font-medium">{label}</p>
                                    <FormField label="Respons (jam kerja)" error={errors[`cyber_response_hours.${key}`]}>
                                        <Input
                                            type="number"
                                            min={0.1}
                                            step="0.5"
                                            value={form.data.cyber_response_hours[key]}
                                            onChange={(event) =>
                                                form.setData('cyber_response_hours', {
                                                    ...form.data.cyber_response_hours,
                                                    [key]: Number(event.target.value),
                                                })
                                            }
                                        />
                                    </FormField>
                                    <FormField label="Perbaikan (hari)" error={errors[`cyber_fix_days.${key}`]}>
                                        <Input
                                            type="number"
                                            min={0.1}
                                            step="0.5"
                                            value={form.data.cyber_fix_days[key]}
                                            onChange={(event) =>
                                                form.setData('cyber_fix_days', {
                                                    ...form.data.cyber_fix_days,
                                                    [key]: Number(event.target.value),
                                                })
                                            }
                                        />
                                    </FormField>
                                </div>
                            ))}
                        </div>
                    </div>
                    <FormField
                        label="Batas retest setelah perbaikan selesai (jam kerja)"
                        error={errors.cyber_retest_hours}
                        className="sm:w-1/2"
                    >
                        <Input
                            type="number"
                            min={0.5}
                            step="0.5"
                            value={form.data.cyber_retest_hours}
                            onChange={(event) => form.setData('cyber_retest_hours', Number(event.target.value))}
                        />
                    </FormField>
                </Section>

                <Section title="Workflow">
                    <Checkbox
                        checked={form.data.self_assign_enabled}
                        onCheckedChange={(checked) => form.setData('self_assign_enabled', checked)}
                        label="Programmer boleh claim (self-assign) task yang sudah di-triage"
                    />
                    <FormField
                        label="Batas reopen (hari sejak selesai)"
                        error={errors.reopen_window_days}
                        className="sm:w-1/2"
                    >
                        <Input
                            type="number"
                            min={0}
                            value={form.data.reopen_window_days}
                            onChange={(event) => form.setData('reopen_window_days', Number(event.target.value))}
                        />
                    </FormField>
                </Section>

                <Section title="Kalender kerja" description="Dasar perhitungan durasi kerja aktual.">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField label="Jam mulai (Senin-Jumat)" error={errors.work_start}>
                            <Input
                                type="time"
                                value={form.data.work_start}
                                onChange={(event) => form.setData('work_start', event.target.value)}
                            />
                        </FormField>
                        <FormField label="Jam selesai (Senin-Jumat)" error={errors.work_end}>
                            <Input
                                type="time"
                                value={form.data.work_end}
                                onChange={(event) => form.setData('work_end', event.target.value)}
                            />
                        </FormField>
                        
                        {form.data.work_days.includes(6) && (
                            <>
                                <FormField label="Jam mulai (Sabtu)" error={errors.work_start_saturday}>
                                    <Input
                                        type="time"
                                        value={form.data.work_start_saturday}
                                        onChange={(event) => form.setData('work_start_saturday', event.target.value)}
                                    />
                                </FormField>
                                <FormField label="Jam selesai (Sabtu)" error={errors.work_end_saturday}>
                                    <Input
                                        type="time"
                                        value={form.data.work_end_saturday}
                                        onChange={(event) => form.setData('work_end_saturday', event.target.value)}
                                    />
                                </FormField>
                            </>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-4">
                        {DAYS.map((day, index) => {
                            const iso = index + 1;

                            return (
                                <Checkbox
                                    key={day}
                                    label={day}
                                    checked={form.data.work_days.includes(iso)}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'work_days',
                                            checked
                                                ? [...form.data.work_days, iso].sort((a, b) => a - b)
                                                : form.data.work_days.filter((d) => d !== iso),
                                        )
                                    }
                                />
                            );
                        })}
                    </div>
                    <InputError message={errors.work_days} />
                </Section>

                {can.manage && (
                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing || !form.isDirty}>
                            Simpan Pengaturan
                        </Button>
                    </div>
                )}
                </fieldset>
            </form>

            <div className="mt-6">
                <HolidaySection holidays={holidays} canManage={can.manage} />
            </div>
        </AppLayout>
    );
}

function Section({ title, description, children }: { title: string; description?: string; children: ReactNode }) {
    return (
        <Card>
            <CardHeader>
                <div>
                    <CardTitle className="text-base">{title}</CardTitle>
                    {description && <CardDescription>{description}</CardDescription>}
                </div>
            </CardHeader>
            <CardContent className="space-y-4">{children}</CardContent>
        </Card>
    );
}

function WeightInputs<K extends string>({
    weights,
    labels,
    onChange,
    total,
    error,
}: {
    weights: Record<K, number>;
    labels: Record<K, string>;
    onChange: (weights: Record<K, number>) => void;
    total: number;
    error?: string;
}) {
    const keys = Object.keys(labels) as K[];
    const valid = Math.abs(total - 1) < 0.001;

    return (
        <div className="space-y-2">
            <div className="grid gap-3 sm:grid-cols-3">
                {keys.map((key) => (
                    <FormField key={key} label={`Bobot ${labels[key]} (%)`}>
                        <Input
                            type="number"
                            min={0}
                            max={100}
                            value={toPercent(weights[key])}
                            onChange={(event) => onChange({ ...weights, [key]: fromPercent(event.target.value) })}
                        />
                    </FormField>
                ))}
            </div>
            <p className={valid ? 'text-muted-foreground text-xs' : 'text-destructive text-xs'}>
                Total bobot: {toPercent(total)}% {valid ? '' : '(harus 100%)'}
            </p>
            <InputError message={error} />
        </div>
    );
}

import { HolidayCalendar } from '@/components/holiday-calendar';

function HolidaySection({ holidays, canManage }: { holidays: SettingsPageProps['holidays']; canManage: boolean }) {
    const form = useForm();

    const submitSync = () => {
        form.post('/settings/holidays/sync', { preserveScroll: true });
    };

    return (
        <Section title="Hari libur & cuti bersama" description="Tanggal ini tidak dihitung sebagai hari kerja.">
            {canManage && (
                <div className="flex justify-end mb-4">
                    <Button 
                        type="button" 
                        variant="outline" 
                        onClick={submitSync}
                        disabled={form.processing}
                    >
                        Sync dari Kalender Google
                    </Button>
                </div>
            )}
            
            <HolidayCalendar holidays={holidays} canManage={canManage} />
        </Section>
    );
}
