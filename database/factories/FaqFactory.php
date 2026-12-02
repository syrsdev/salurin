<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_wilayah' => null,
            'pertanyaan' => fake()->sentence(),
            'jawaban' => fake()->paragraph(),
            'sumber' => 'internal',
            'status' => 'draft',
            'dibuat_oleh' => null,
            'dijawab_oleh' => null,
            'ditinjau_oleh' => null,
            'catatan_admin' => null,
            'diterbitkan_pada' => null,
        ];
    }
}
