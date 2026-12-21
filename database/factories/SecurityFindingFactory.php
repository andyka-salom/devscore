<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SecurityFindingStatus;
use App\Enums\SecuritySeverity;
use App\Models\Project;
use App\Models\SecurityFinding;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityFinding>
 */
class SecurityFindingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $foundAt = now()->subHours(2);

        return [
            'project_id' => Project::factory(),
            'reported_by' => User::factory()->cyber(),
            'title' => 'Endpoint '.fake()->word().' tanpa otorisasi',
            'system' => fake()->randomElement(['ERP', 'POS', 'E-Commerce']),
            'severity' => SecuritySeverity::High,
            'description' => fake()->paragraph(),
            'business_impact' => 'Data pelanggan dapat diakses pihak yang tidak berwenang.',
            'steps_to_reproduce' => "1. Login sebagai kasir\n2. Panggil endpoint admin",
            'recommendation' => 'Tambahkan pengecekan role pada middleware endpoint.',
            'evidence_paths' => null,
            'status' => SecurityFindingStatus::Pending,
            'found_at' => $foundAt,
            'fix_due_at' => $foundAt->copy()->addDays(7),
        ];
    }

    /**
     * Hanya untuk menyiapkan data test; kode aplikasi memakai RejectSecurityFinding.
     */
    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => SecurityFindingStatus::Rejected,
            'reviewed_by' => User::factory()->manager(),
            'reviewed_at' => now(),
            'review_note' => 'False positive.',
        ]);
    }
}
