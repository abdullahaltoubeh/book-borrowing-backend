<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+9639'.fake()->unique()->numerify('########'),
            'phone_verified_at' => null,
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Borrower,
            'locale' => 'ar',
            'address' => fake()->streetAddress(),
            'city' => 'Damascus',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function borrower(): static
    {
        return $this->state(fn () => ['role' => UserRole::Borrower]);
    }
}
