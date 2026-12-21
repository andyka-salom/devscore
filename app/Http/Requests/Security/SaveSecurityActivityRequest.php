<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use App\Enums\SecurityActivityType;
use App\Models\SecurityActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveSecurityActivityRequest extends FormRequest
{
    use HasEvidenceFiles;

    /** Role dicek sebelum validasi agar user tanpa akses mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SecurityActivity::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(SecurityActivityType::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis aktivitas',
            'title' => 'judul',
            'description' => 'deskripsi',
            'project_id' => 'project',
            'assignee_id' => 'penanggung jawab',
            'due_date' => 'jatuh tempo',
        ];
    }

    /**
     * @return array{type: string, title: string, description: string|null, project_id: int|null, assignee_id: int|null, due_date: string}
     */
    public function activityData(): array
    {
        return [
            'type' => $this->string('type')->toString(),
            'title' => $this->string('title')->trim()->toString(),
            'description' => $this->optionalText('description'),
            'project_id' => $this->filled('project_id') ? $this->integer('project_id') : null,
            'assignee_id' => $this->filled('assignee_id') ? $this->integer('assignee_id') : null,
            'due_date' => $this->string('due_date')->toString(),
        ];
    }
}
