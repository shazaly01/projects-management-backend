<?php

namespace Database\Factories;

use App\Models\Party;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', 'now');

        return [
            'name' => 'مشروع ' . fake()->streetName(),
            // إنشاء عميل وربطه تلقائياً
            'owner_id' => Party::factory()->client(),
            'location' => fake()->address(),
            'contract_value' => fake()->randomFloat(2, 100000, 5000000), // عقد بين 100 ألف و 5 مليون
            'estimated_cost' => function (array $attributes) {
                // التكلفة التقديرية تكون عادة 70-80% من قيمة العقد
                return $attributes['contract_value'] * 0.75;
            },
            'start_date' => $startDate,
            'end_date' => fake()->dateTimeBetween($startDate, '+2 years'),
            'status' => fake()->randomElement(['active', 'pending', 'completed']),
        ];
    }
}
