<?php

namespace Database\Factories;

use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'class' => fake()->randomElement(['10-A', '10-B', '11-A', '11-B', '12-A']),
            'semester' => fake()->numberBetween(1, 6),
            'gender' => fake()->randomElement(['male', 'female']),
            'major_id' => Major::factory(),
        ];
    }
}
