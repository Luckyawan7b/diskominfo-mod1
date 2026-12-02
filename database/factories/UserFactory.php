<?php

namespace Database\Factories;

use App\Models\Role;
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
            'nama_penanggung_jawab' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_hp' => '0812-' . fake()->numerify('####-####'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role_id' => Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator Dinas'])->id,
            'nama_dinas' => null,
            'alias' => null,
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

    /**
     * State: user dengan role admin.
     */
    public function admin(): static
    {
        return $this->state(function () {
            $role = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Administrator']);

            return ['role_id' => $role->id];
        });
    }

    /**
     * State: user dengan role operator.
     */
    public function operator(): static
    {
        return $this->state(function () {
            $role = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator Dinas']);

            return ['role_id' => $role->id];
        });
    }

    /**
     * State: set instansi OPD dan alias.
     */
    public function opd(string $namaDinas, string $alias): static
    {
        return $this->state(fn () => [
            'nama_dinas' => $namaDinas,
            'alias'      => $alias,
        ]);
    }
}
