<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public const PASSWORD = 'ein-langes-Test-Passwort-1';

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Test Konto', 'email' => fake()->unique()->userName().'@schule.example', 'password' => self::PASSWORD, 'role' => 'reader'];
    }

    public function editor(): static
    {
        return $this->state(['role' => 'editor'])->withTwoFactor();
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin'])->withTwoFactor();
    }

    public function withTwoFactor(): static
    {
        return $this->afterCreating(fn (User $user) => $user->forceFill(['two_factor_secret' => self::SECRET, 'two_factor_confirmed_at' => now()])->save());
    }
}
