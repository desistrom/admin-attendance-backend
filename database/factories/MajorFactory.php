<?php

namespace Database\Factories;

use App\Models\Major;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Major>
 */
class MajorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['RPL', 'TKJ', 'Multimedia', 'Akuntansi', 'Administrasi Perkantoran']).' '.fake()->unique()->numberBetween(1, 99),
        ];
    }
}
