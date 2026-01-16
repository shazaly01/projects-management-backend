<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PartyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(), // أو fake()->name()
            'type' => fake()->randomElement(['client', 'supplier', 'subcontractor', 'employee']),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'tax_number' => fake()->unique()->numerify('#########'),
            'address' => fake()->address(),
        ];
    }

    // حالات مساعدة (States) لاستخدامها في الاختبارات
    public function client()
    {
        return $this->state(fn (array $attributes) => ['type' => 'client']);
    }

    public function supplier()
    {
        return $this->state(fn (array $attributes) => ['type' => 'supplier']);
    }
}
