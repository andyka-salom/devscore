<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Services\Security\EvidenceStore;
use Illuminate\Foundation\Http\FormRequest;

final class CompleteSecurityActivityRequest extends FormRequest
{
    use HasEvidenceFiles;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $evidence = EvidenceStore::rules();
        $evidence['evidence'] = ['required', 'array', 'min:1', 'max:'.EvidenceStore::MAX_FILES];

        return [
            'result' => ['required', 'string', 'max:20000'],
            ...$evidence,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['result' => 'hasil', 'evidence' => 'bukti', 'evidence.*' => 'bukti'];
    }
}
