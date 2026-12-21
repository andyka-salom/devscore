<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Enums\SecuritySeverity;
use App\Models\SecurityFinding;
use App\Services\Security\EvidenceStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveSecurityFindingRequest extends FormRequest
{
    use HasEvidenceFiles;

    /** Role dicek sebelum validasi agar user tanpa akses mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SecurityFinding::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'system' => ['nullable', 'string', 'max:150'],
            'severity' => ['required', Rule::enum(SecuritySeverity::class)],
            'description' => ['nullable', 'string', 'max:20000'],
            'business_impact' => ['nullable', 'string', 'max:5000'],
            'steps_to_reproduce' => ['nullable', 'string', 'max:20000'],
            'recommendation' => ['required', 'string', 'max:20000'],
            'found_at' => ['nullable', 'date', 'before_or_equal:now'],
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
            'system' => 'sistem/modul',
            'severity' => 'severity',
            'description' => 'deskripsi',
            'business_impact' => 'dampak bisnis',
            'steps_to_reproduce' => 'langkah reproduksi',
            'recommendation' => 'rekomendasi perbaikan',
            'found_at' => 'waktu ditemukan',
            'evidence' => 'evidence',
            'evidence.*' => 'evidence',
        ];
    }

    /**
     * @return array{title: string, system: string|null, severity: string, description: string|null, business_impact: string|null, steps_to_reproduce: string|null, recommendation: string, found_at: string|null}
     */
    public function findingData(): array
    {
        return [
            'title' => $this->string('title')->trim()->toString(),
            'system' => $this->optionalText('system'),
            'severity' => $this->string('severity')->toString(),
            'description' => $this->optionalText('description'),
            'business_impact' => $this->optionalText('business_impact'),
            'steps_to_reproduce' => $this->optionalText('steps_to_reproduce'),
            'recommendation' => $this->string('recommendation')->trim()->toString(),
            'found_at' => $this->optionalText('found_at'),
        ];
    }
}
