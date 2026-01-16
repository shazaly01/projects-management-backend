<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use App\Models\Party;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(), // ينشئ مشروعاً تلقائياً
            'party_id' => Party::factory(),     // ينشئ مستفيداً تلقائياً
            'amount' => fake()->randomFloat(2, 100, 50000),
            'date' => fake()->dateTimeBetween('-1 year', 'now'),
            'payment_method' => fake()->randomElement(['cash', 'check', 'bank_transfer']),
            'description' => fake()->sentence(),
            // الافتراضي نجعله مصروف
            'type' => 'expense',
            'category_id' => ExpenseCategory::factory(),
        ];
    }

    // حالة خاصة للإيرادات (بدون تصنيف مصروفات)
    public function income()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'income',
                'category_id' => null,
            ];
        });
    }

    // حالة خاصة للمصروفات (تأكيد وجود تصنيف)
    public function expense()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'expense',
                'category_id' => ExpenseCategory::factory(),
            ];
        });
    }
}
