import { FileText, Paperclip, X } from 'lucide-react';
import type { ChangeEvent } from 'react';

import { Badge, type BadgeTone } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import type {
    EvidenceLink,
    SecurityActivityStatus,
    SecurityFindingStatus,
    SecurityIncidentStatus,
    SecurityReviewStatus,
    SecuritySeverity,
    SlaInfo,
    SlaState,
} from '@/types/security';

export const SEVERITY_TONE: Record<SecuritySeverity, BadgeTone> = {
    critical: 'danger',
    high: 'warning',
    medium: 'info',
    low: 'neutral',
};

export const FINDING_STATUS_TONE: Record<SecurityFindingStatus, BadgeTone> = {
    pending: 'warning',
    in_progress: 'progress',
    closed: 'success',
    rejected: 'muted',
};

export const INCIDENT_STATUS_TONE: Record<SecurityIncidentStatus, BadgeTone> = {
    detected: 'danger',
    escalated: 'warning',
    contained: 'progress',
    recovered: 'info',
    closed: 'success',
};

export const REVIEW_STATUS_TONE: Record<SecurityReviewStatus, BadgeTone> = {
    requested: 'warning',
    cleared: 'success',
    conditional: 'info',
    blocked: 'danger',
    cancelled: 'muted',
};

export const ACTIVITY_STATUS_TONE: Record<SecurityActivityStatus, BadgeTone> = {
    scheduled: 'info',
    done: 'success',
    cancelled: 'muted',
};

const SLA: Record<SlaState, { label: string; tone: BadgeTone }> = {
    on_time: { label: 'Sesuai SLA', tone: 'success' },
    late: { label: 'Lewat SLA', tone: 'danger' },
    pending: { label: 'Dalam SLA', tone: 'warning' },
};

const hours = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export function SlaStateBadge({ state }: { state: SlaState }) {
    return <Badge tone={SLA[state].tone}>{SLA[state].label}</Badge>;
}

/** Badge SLA respons beserta durasi (jam kerja) dibanding batasnya. */
export function SlaBadge({ sla, label = 'Respons' }: { sla: SlaInfo; label?: string }) {
    return (
        <span className="inline-flex flex-wrap items-center gap-1.5">
            <SlaStateBadge state={sla.state} />
            <span className="text-muted-foreground text-xs">
                {label} {sla.hours === null ? '—' : `${hours.format(sla.hours)} jam`} / batas{' '}
                {hours.format(sla.limit_hours)} jam kerja
            </span>
        </span>
    );
}

/** Daftar evidence; gambar ditampilkan sebagai thumbnail, file lain sebagai tautan. */
export function EvidenceList({ files, empty = 'Tidak ada evidence.' }: { files: EvidenceLink[]; empty?: string }) {
    if (files.length === 0) {
        return <p className="text-sm text-slate-400 italic">{empty}</p>;
    }

    return (
        <div className="flex flex-wrap gap-3">
            {files.map((file, index) => (
                <a
                    key={file.url}
                    href={file.url}
                    target="_blank"
                    rel="noreferrer"
                    title={`Buka evidence ${index + 1}`}
                    className="block overflow-hidden rounded-lg border border-slate-200 bg-white text-xs hover:border-slate-400"
                >
                    {file.is_image ? (
                        <img src={file.url} alt={`Evidence ${index + 1}`} className="h-24 w-32 object-cover" />
                    ) : (
                        <span className="flex h-24 w-32 flex-col items-center justify-center gap-1 p-2 text-center">
                            <FileText className="text-muted-foreground size-6" />
                            <span className="line-clamp-2 break-all">{file.name}</span>
                        </span>
                    )}
                </a>
            ))}
        </div>
    );
}

/** Input file evidence (gambar, PDF, teks/log) dengan daftar file terpilih. */
export function EvidencePicker({
    id = 'evidence',
    files,
    max,
    onChange,
}: {
    id?: string;
    files: File[];
    max: number;
    onChange: (files: File[]) => void;
}) {
    const add = (event: ChangeEvent<HTMLInputElement>) => {
        onChange([...files, ...Array.from(event.target.files ?? [])].slice(0, max));
        event.target.value = '';
    };

    return (
        <div className="space-y-2">
            {files.length > 0 && (
                <ul className="space-y-1">
                    {files.map((file, index) => (
                        <li
                            key={`${file.name}-${index}`}
                            className="flex items-center justify-between gap-2 rounded-md border px-3 py-1.5 text-sm"
                        >
                            <span className="flex min-w-0 items-center gap-2">
                                <Paperclip className="text-muted-foreground size-3.5 shrink-0" />
                                <span className="truncate">{file.name}</span>
                            </span>
                            <button
                                type="button"
                                onClick={() => onChange(files.filter((_, position) => position !== index))}
                                className="text-muted-foreground hover:text-destructive"
                                title="Hapus file"
                            >
                                <X className="size-4" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <Input
                id={id}
                type="file"
                multiple
                accept="image/*,.pdf,.txt,.log,.csv,.json"
                disabled={files.length >= max}
                onChange={add}
            />
        </div>
    );
}

/** Error validasi untuk `evidence` atau salah satu `evidence.N`. */
export function evidenceError(errors: Record<string, string | undefined>): string | undefined {
    return errors.evidence ?? Object.entries(errors).find(([key]) => key.startsWith('evidence.'))?.[1];
}

/** Error validasi yang tidak terikat ke field form (mis. "Temuan sudah diproses."). */
export function ActionErrors({ errors, keys }: { errors: Record<string, string | undefined>; keys: string[] }) {
    const messages = keys.map((key) => errors[key]).filter((message): message is string => !!message);

    if (messages.length === 0) return null;

    return (
        <div className="text-destructive space-y-1 text-sm">
            {messages.map((message) => (
                <p key={message}>{message}</p>
            ))}
        </div>
    );
}

/** Nilai default input datetime-local: sekarang, zona waktu browser. */
export function nowLocal(): string {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 16);
}
