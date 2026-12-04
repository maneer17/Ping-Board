<?php

namespace Database\Factories;

use App\Enums\MonitorState;
use App\Models\Monitor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'url' => 'https://93.184.216.34/'.fake()->slug(2),
            'interval_minutes' => fake()->randomElement([1, 5, 10]),
            'expected_status' => 200,
            'is_public' => false,
            'state' => MonitorState::Unknown,
            'consecutive_failures' => 0,
            'last_checked_at' => null,
            'next_check_at' => null,
        ];
    }
}
