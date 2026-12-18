<?php

namespace Database\Factories;

use App\Models\User;
use App\Enums\UserStatus;
use App\Enums\UserType;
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
        ];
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

    public function candidate(): static
    {
        return $this->state(fn () => ['user_type' => UserType::CANDIDATE, 'status' => UserStatus::ACTIVE]);
    }

    public function employer(): static
    {
        return $this->state(fn () => ['user_type' => UserType::EMPLOYER, 'status' => UserStatus::ACTIVE]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['user_type' => UserType::ADMIN, 'status' => UserStatus::ACTIVE]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => UserStatus::SUSPENDED]);
    }
}
