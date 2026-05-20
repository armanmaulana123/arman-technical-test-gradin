<?php

namespace Database\Factories;

use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    protected $model = Courier::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'nik' => fake()->unique()->numerify('################'),
            'level' => fake()->numberBetween(Courier::MIN_LEVEL, Courier::MAX_LEVEL),
            'vehicle_type' => fake()->randomElement(['motorcycle', 'car', 'bicycle', 'van']),
            'vehicle_plate' => strtoupper(fake()->bothify('?? #### ???')),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }

    public function level(int $level): self
    {
        return $this->state(fn () => ['level' => $level]);
    }

    public function inactive(): self
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
