<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Branch;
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
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::CallCenter->value,
            'branch_id' => null,
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin->value,
            'branch_id' => null,
        ]);
    }

    public function callCenter(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::CallCenter->value,
            'branch_id' => null,
        ]);
    }

    public function delivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Delivery->value,
            'branch_id' => null,
        ]);
    }

    public function cashier(?Branch $branch = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Cashier->value,
            'branch_id' => $branch?->id ?? Branch::factory(),
        ]);
    }
}
