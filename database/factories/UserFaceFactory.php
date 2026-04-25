<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserFace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserFace>
 */
class UserFaceFactory extends Factory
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
            'photo_path' => 'faces/1/placeholder.jpg',
            'is_primary' => false,
            'uploaded_by' => fake()->randomElement(['user', 'admin']),
        ];
    }
}
