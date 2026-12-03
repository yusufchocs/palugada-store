<?php

namespace Database\Factories;

use App\Enums\ProductCategory;
use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement([
            'iPhone 11', 'iPhone 12', 'iPhone 13 Pro', 'Galaxy S21 FE', 'Galaxy S22 Ultra',
            'Redmi Note 12 Pro', 'Poco X5 Pro', 'Reno 8 5G', 'Vivo V25 5G', 'Realme GT Neo 3',
        ]);
        $variant = fake()->randomElement(['64 GB · Hitam', '128 GB · Putih', '256 GB · Biru', '128 GB · Hitam']);
        $imei = (string) fake()->unique()->numerify('35############');

        return [
            'brand_id' => Brand::factory(),
            'category' => ProductCategory::Phone,
            'name' => $name,
            'slug' => Str::slug(implode(' ', [$name, $variant, Str::substr($imei, -4)])),
            'variant' => $variant,
            'price' => fake()->numberBetween(15, 200) * 100_000,
            'imei' => $imei,
            'battery_health' => fake()->numberBetween(80, 100),
            'icloud_status' => 'Aman · sudah logout',
            'region' => 'Indonesia (PA/A)',
            'true_tone' => 'Berfungsi',
            'face_id' => 'Berfungsi',
            'physical_condition' => 'Sangat baik, mulus',
            'completeness' => fake()->randomElement(['Unit, kabel charger, box', 'Unit + Charger', 'Unit Only']),
            'service_history' => 'Belum pernah servis',
            'qc_passed' => true,
            'qc_checklist' => array_keys(Product::QC_CHECKLIST),
            'qc_notes' => 'Semua fungsi normal (layar, kamera, speaker, sinyal), baterai sehat, siap pakai.',
            'warranty_days' => 30,
            'is_featured' => false,
            'is_hidden' => false,
            'status' => UnitStatus::Available,
            'main_image' => null,
            'gallery_images' => [],
        ];
    }

    /**
     * Indicate that the unit is shown in the home page featured section.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the unit is a smartwatch, identified by its serial number.
     */
    public function watch(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => ProductCategory::Watch,
            'name' => 'Galaxy Watch 6',
            'variant' => '44 mm · Graphite',
            'imei' => strtoupper(fake()->unique()->bothify('R??#######')),
        ]);
    }

    /**
     * Indicate that the unit is a tablet.
     */
    public function tablet(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => ProductCategory::Tablet,
            'name' => 'Galaxy Tab S9',
            'variant' => '8 GB / 128 GB · Graphite',
        ]);
    }

    /**
     * Indicate that the unit is currently booked.
     */
    public function booking(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UnitStatus::Booking,
        ]);
    }

    /**
     * Indicate that the unit has been handed over to the customer.
     */
    public function sold(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => UnitStatus::Sold,
        ]);
    }
}
