<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Enums\SecuritySeverity;
use App\Models\SecurityIncident;
use App\Services\Security\EvidenceStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveSecurityIncidentRequest extends FormRequest
{
    use HasEvidenceFiles;

    /** Role dicek sebelum validasi agar user tanpa akses mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SecurityIncident::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'severity' => ['required', Rule::enum(SecuritySeverity::class)],
            'source' => ['nullable', 'string', 'max:150'],
            'affected_systems' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:20000'],
            'impact' => ['nullable', 'string', 'max:5000'],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
            ...EvidenceStore::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'project_id' => 'project',
            'title' => 'judul',
            'source' => 'sumber',
            'affected_systems' => 'sistem terdampak',
            'description' => 'deskripsi',
            'impact' => 'dampak',
            'detected_at' => 'waktu terdeteksi',
            'evidence' => 'evidence',
            'evidence.*' => 'evidence',
        ];
    }

    /**
     * @return array{project_id: int|null, title: string, severity: string, source: string|null, affected_systems: string|null, description: string, impact: string|null, detected_at: string|null}
     */
    public function incidentData(): array
    {
        return [
            'project_id' => $this->filled('project_id') ? $this->integer('project_id') : null,
            'title' => $this->string('title')->trim()->toString(),
            'severity' => $this->string('severity')->toString(),
            'source' => $this->optionalText('source'),
            'affected_systems' => $this->optionalText('affected_systems'),
            'description' => $this->string('description')->trim()->toString(),
            'impact' => $this->optionalText('impact'),
            'detected_at' => $this->optionalText('detected_at'),
        ];
    }
}
