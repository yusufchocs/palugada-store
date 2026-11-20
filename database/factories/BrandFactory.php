<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    /**
     * Counts brands built in this process, so the slug stays unique even when a
     * test also creates a brand of the same name by hand.
     */
    private static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement([
            'Apple', 'Samsung', 'Xiaomi', 'Oppo', 'Vivo', 'Realme', 'Infinix', 'Asus', 'Google', 'Sony',
        ]);

        self::$sequence++;

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.self::$sequence,
        ];
    }
}
