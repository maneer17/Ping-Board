<?php

namespace Database\Factories;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlertChannel>
 */
class AlertChannelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'type' => AlertChannelType::Email,
            'target' => fake()->safeEmail(),
            'is_active' => true,
        ];
    }
}
