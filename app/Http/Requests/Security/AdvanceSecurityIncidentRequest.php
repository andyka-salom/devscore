<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Services\Security\EvidenceStore;
use Illuminate\Foundation\Http\FormRequest;

final class AdvanceSecurityIncidentRequest extends FormRequest
{
    use HasEvidenceFiles;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:20000'],
            'root_cause' => ['nullable', 'string', 'max:20000'],
            'prevention' => ['nullable', 'string', 'max:20000'],
            ...EvidenceStore::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'note' => 'catatan tindakan',
            'root_cause' => 'akar masalah',
            'prevention' => 'rencana pencegahan',
            'evidence' => 'evidence',
            'evidence.*' => 'evidence',
        ];
    }

    public function rootCause(): ?string
    {
        return $this->optionalText('root_cause');
    }

    public function prevention(): ?string
    {
        return $this->optionalText('prevention');
    }
}
