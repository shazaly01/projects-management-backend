<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseCategoryFactory extends Factory
{
    public function definition(): array
    {
        // استخدام unique لمنع تكرار الأسماء أثناء التوليد العشوائي
        return [
            'name' => fake()->unique()->randomElement([
                'مواد بناء', 'أجور عمالة', 'أعمال كهرباء', 'أعمال سباكة', 'نثريات', 'وقود وصيانة'
            ]),
        ];
    }
}
