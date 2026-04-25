<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\ScheduleLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleLocation>
 */
class ScheduleLocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'latitude' => -6.2000000,
            'longitude' => 106.8166660,
            'radius' => 100,
        ];
    }
}
