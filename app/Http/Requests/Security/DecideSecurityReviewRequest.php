<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Enums\SecurityReviewStatus;
use App\Services\Security\EvidenceStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DecideSecurityReviewRequest extends FormRequest
{
    use HasEvidenceFiles;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(array_map(
                static fn (SecurityReviewStatus $status): string => $status->value,
                SecurityReviewStatus::decisions(),
            ))],
            'note' => ['nullable', 'string', 'max:20000'],
            ...EvidenceStore::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['decision' => 'rekomendasi', 'note' => 'catatan', 'evidence' => 'laporan', 'evidence.*' => 'laporan'];
    }

    public function decision(): SecurityReviewStatus
    {
        return SecurityReviewStatus::from($this->string('decision')->toString());
    }

    public function note(): ?string
    {
        return $this->optionalText('note');
    }
}
