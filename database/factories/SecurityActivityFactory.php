<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SecurityActivityStatus;
use App\Enums\SecurityActivityType;
use App\Models\SecurityActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityActivity>
 */
class SecurityActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $creator = User::factory()->cyber();

        return [
            'type' => SecurityActivityType::AccessReview,
            'title' => 'Review akses administrator',
            'description' => null,
            'project_id' => null,
            'assignee_id' => $creator,
            'created_by' => fn (array $attributes): mixed => $attributes['assignee_id'],
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => SecurityActivityStatus::Scheduled,
        ];
    }

    /**
     * Hanya untuk menyiapkan data test; kode aplikasi memakai CompleteSecurityActivity.
     */
    public function done(?string $completedAt = null): static
    {
        return $this->state(fn (): array => [
            'status' => SecurityActivityStatus::Done,
            'completed_at' => $completedAt ?? now(),
            'result' => 'Selesai tanpa temuan.',
        ]);
    }

    /**
     * Hanya untuk menyiapkan data test; kode aplikasi memakai CancelSecurityActivity.
     */
    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => SecurityActivityStatus::Cancelled,
            'cancelled_by' => User::factory()->manager(),
            'cancel_reason' => 'Tidak relevan bulan ini.',
        ]);
    }
}
