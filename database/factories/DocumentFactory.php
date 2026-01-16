<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word() . '.pdf',
            'file_path' => 'documents/' . fake()->uuid() . '.pdf',
            // الحقول التالية تترك فارغة ليتم تعبئتها بواسطة المودل الأب
            'documentable_id' => null,
            'documentable_type' => null,
        ];
    }
}
