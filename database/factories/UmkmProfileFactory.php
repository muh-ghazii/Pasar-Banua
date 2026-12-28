<?php

namespace Database\Factories;

use App\Enums\UmkmStatus;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UmkmProfile>
 */
class UmkmProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'UMKM '.ucfirst(fake()->unique()->word()).' '.ucfirst(fake()->word());

        return [
            'user_id' => User::factory()->seller(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(12),
            'city' => fake()->randomElement(['Banjarmasin', 'Martapura', 'Kandangan', 'Barabai', 'Amuntai']),
            'phone' => '08'.fake()->numerify('##########'),
            'bank_name' => 'Bank Kalsel',
            'bank_account_number' => fake()->numerify('00########'),
            'bank_account_holder' => fake()->name(),
            'status' => UmkmStatus::Approved,
            'verified_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => UmkmStatus::Pending, 'verified_at' => null]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => UmkmStatus::Rejected, 'verified_at' => null]);
    }

    public function withoutBankAccount(): static
    {
        return $this->state(['bank_name' => null, 'bank_account_number' => null, 'bank_account_holder' => null]);
    }

    public function forUser(User $user): static
    {
        return $this->state(['user_id' => $user->id]);
    }
}
