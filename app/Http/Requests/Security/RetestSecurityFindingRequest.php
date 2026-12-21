<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Enums\RetestResult;
use App\Services\Security\EvidenceStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RetestSecurityFindingRequest extends FormRequest
{
    use HasEvidenceFiles;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'result' => ['required', Rule::enum(RetestResult::class)],
            'notes' => ['required', 'string', 'max:20000'],
            ...EvidenceStore::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['result' => 'hasil retest', 'notes' => 'catatan retest', 'evidence' => 'evidence', 'evidence.*' => 'evidence'];
    }

    public function result(): RetestResult
    {
        return RetestResult::from($this->string('result')->toString());
    }
}
