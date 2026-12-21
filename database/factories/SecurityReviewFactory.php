<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SecurityReviewStatus;
use App\Models\Project;
use App\Models\SecurityReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityReview>
 */
class SecurityReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'requested_by' => User::factory()->programmer(),
            'title' => 'Release '.fake()->numerify('v#.#.#'),
            'scope' => 'Modul checkout dan payment webhook.',
            'go_live_date' => now()->addDays(5)->toDateString(),
            'is_risky' => true,
            'status' => SecurityReviewStatus::Requested,
        ];
    }
}
