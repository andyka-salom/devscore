<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SecurityIncidentStatus;
use App\Enums\SecuritySeverity;
use App\Models\SecurityIncident;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityIncident>
 */
class SecurityIncidentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => null,
            'reported_by' => User::factory()->cyber(),
            'title' => 'Login mencurigakan pada akun admin',
            'severity' => SecuritySeverity::High,
            'source' => 'Alert Google Workspace',
            'affected_systems' => 'Google Workspace',
            'description' => fake()->paragraph(),
            'impact' => 'Potensi pengambilalihan akun.',
            'status' => SecurityIncidentStatus::Detected,
            'detected_at' => now()->subHour(),
        ];
    }
}
