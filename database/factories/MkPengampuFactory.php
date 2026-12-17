<?php

namespace Database\Factories;

use App\Models\MkPengampu;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkPengampu>
 */
class MkPengampuFactory extends Factory
{
    protected $model = MkPengampu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kode_mk' => strtoupper($this->faker->bothify('SI##??')),
            'tahun_akademik' => '2025/2026',
            'semester' => '1',
            'kelas' => 'REG',
            'is_koordinator' => false,
        ];
    }

    public function koordinator(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_koordinator' => true,
        ]);
    }
}
