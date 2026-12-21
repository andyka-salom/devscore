<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Programmer,
            'is_active' => true,
        ];
    }

    public function programmer(): static
    {
        return $this->state(['role' => Role::Programmer]);
    }

    public function qa(): static
    {
        return $this->state(['role' => Role::Qa]);
    }

    public function manager(): static
    {
        return $this->state(['role' => Role::Manager]);
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    /**
     * Chief: akses semua menu, hanya lihat.
     */
    public function chief(): static
    {
        return $this->state(['role' => Role::Chief]);
    }

    /**
     * UI/UX Designer: anggota project, boleh mengajukan fitur & melaporkan bug.
     */
    public function designer(): static
    {
        return $this->state(['role' => Role::Designer]);
    }

    /**
     * Cyber Security: melihat semua project, mencatat temuan kerentanan & insiden.
     */
    public function cyber(): static
    {
        return $this->state(['role' => Role::Cyber]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
