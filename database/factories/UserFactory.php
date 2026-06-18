<?php

namespace Database\Factories;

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
            'nom'        => fake()->lastName(),
            'prenom'     => fake()->firstName(),
            'email'      => fake()->unique()->safeEmail(),
            'password'   => static::$password ??= Hash::make('password'),
            'mfa_active' => false,
            'statut'     => 'actif',
        ];
    }

    /**
     * Set MFA active state.
     */
    public function withMfa(): static
    {
        return $this->state(fn (array $attributes) => [
            'mfa_active' => true,
            'mfa_secret' => Str::random(32),
        ]);
    }

    /**
     * Create an inactive/suspended user.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'suspendu',
        ]);
    }
}
