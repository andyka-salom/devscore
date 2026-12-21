<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Models\SecurityReview;
use Illuminate\Foundation\Http\FormRequest;

final class SaveSecurityReviewRequest extends FormRequest
{
    use HasEvidenceFiles;

    /** Role dicek sebelum validasi agar user tanpa akses mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SecurityReview::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'scope' => ['nullable', 'string', 'max:20000'],
            'go_live_date' => ['required', 'date_format:Y-m-d'],
            'is_risky' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'project_id' => 'project',
            'title' => 'nama release',
            'scope' => 'scope',
            'go_live_date' => 'tanggal go-live',
            'is_risky' => 'release berisiko',
        ];
    }

    /**
     * @return array{title: string, scope: string|null, go_live_date: string, is_risky: bool}
     */
    public function reviewData(): array
    {
        return [
            'title' => $this->string('title')->trim()->toString(),
            'scope' => $this->optionalText('scope'),
            'go_live_date' => $this->string('go_live_date')->toString(),
            'is_risky' => $this->boolean('is_risky'),
        ];
    }
}
